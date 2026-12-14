<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Revisions\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Modules\Modul2\Features\Revisions\Data\DeadlineEvaluationResult;
use App\Modules\Modul2\Features\Revisions\Data\RevisionDueDateResult;
use App\Modules\Modul2\Features\Revisions\Data\RevisionNotificationRecord;
use App\Modules\Modul2\Features\Revisions\Data\RevisionNotificationStatus;
use App\Modules\Modul2\Features\Revisions\Data\RevisionNotificationType;
use App\Modules\Modul2\Features\Revisions\Data\RevisionStatus;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Validation\ValidationException;

/**
 * F09.4 (v2.1): penetapan/perubahan tenggat revisi oleh Ketua Sidang (Pembimbing 1),
 * pengingat mendekati tenggat ke mahasiswa, dan eskalasi keterlambatan ke Ketua Sidang.
 */
final class RevisionDeadlineService
{
    public const CHAIR_ROLE = 'supervisor_1';

    /**
     * Tetapkan atau ubah tenggat revisi oleh Ketua Sidang (Pembimbing 1).
     *
     * @throws RuleViolationException 409 bila bukan Pembimbing 1 atau revisi sudah selesai
     * @throws ValidationException 422 bila tenggat lebih awal dari tanggal pelaksanaan
     */
    public function setDueDate(
        RevisionStatus $status,
        ?DateTimeImmutable $currentDueDate,
        DateTimeImmutable $newDueDate,
        DateTimeImmutable $examDate,
        int $actorId,
        string $actorRole,
        ?string $note = null,
        ?DateTimeImmutable $at = null,
    ): RevisionDueDateResult {
        if ($actorRole !== self::CHAIR_ROLE) {
            throw RuleViolationException::because([
                new Reason('only_chair_can_set_due_date', 'Hanya Ketua Sidang (Pembimbing 1) yang berwenang menetapkan atau mengubah tenggat revisi.'),
            ]);
        }

        if ($status === RevisionStatus::Completed) {
            throw RuleViolationException::because([
                new Reason('revision_already_completed', 'Tenggat tidak dapat diubah karena revisi sudah selesai.'),
            ]);
        }

        $tz = new DateTimeZone('Asia/Jakarta');
        $normalizedNew = $this->toDate($newDueDate, $tz);
        $normalizedExam = $this->toDate($examDate, $tz);

        if ($normalizedNew < $normalizedExam) {
            throw ValidationException::withMessages([
                'due_date' => ['Tenggat revisi tidak boleh lebih awal dari tanggal pelaksanaan sidang.'],
            ]);
        }

        $normalizedCurrent = $currentDueDate !== null ? $this->toDate($currentDueDate, $tz) : null;
        $timestamp = $at ?? new DateTimeImmutable('now', $tz);
        $trimmedNote = $note !== null && trim($note) !== '' ? trim($note) : null;

        $historyEntry = [
            'at' => $timestamp->format(DateTimeImmutable::ATOM),
            'by' => $actorId,
            'action' => $normalizedCurrent === null ? 'set_due_date' : 'update_due_date',
            'note' => $trimmedNote,
            'from' => $normalizedCurrent?->format('Y-m-d'),
            'to' => $normalizedNew->format('Y-m-d'),
        ];

        return new RevisionDueDateResult(
            previousDueDate: $normalizedCurrent,
            dueDate: $normalizedNew,
            dueSetBy: $actorId,
            dueSetAt: $timestamp,
            notifyStudents: true,
            historyEntry: $historyEntry,
        );
    }

    /**
     * Periksa apakah pengingat atau eskalasi perlu dikirim pada tanggal $today.
     *
     * @param  bool  $hasSubmission  sudah ada dokumen revisi yang diunggah pada putaran aktif
     * @param  list<int>  $studentIds  daftar ID mahasiswa anggota kelompok
     * @param  list<RevisionNotificationRecord>  $existingNotifications  riwayat notifikasi revisi ini
     */
    public function evaluate(
        ?DateTimeImmutable $dueDate,
        RevisionStatus $status,
        bool $hasSubmission,
        DateTimeImmutable $today,
        array $studentIds,
        int $chairId,
        array $existingNotifications = [],
        int $reminderDaysBefore = 3,
    ): DeadlineEvaluationResult {
        if ($dueDate === null || $status === RevisionStatus::Completed) {
            return new DeadlineEvaluationResult([], null);
        }

        $tz = new DateTimeZone('Asia/Jakarta');
        $dueDay = $this->toDate($dueDate, $tz);
        $todayDay = $this->toDate($today, $tz);

        if ($todayDay > $dueDay) {
            $alreadySent = $this->hasSentNotification(
                $existingNotifications,
                RevisionNotificationType::Escalation,
                $chairId,
            );

            return new DeadlineEvaluationResult(
                reminderRecipientIds: [],
                escalationRecipientId: $alreadySent ? null : $chairId,
            );
        }

        if ($hasSubmission) {
            return new DeadlineEvaluationResult([], null);
        }

        $daysRemaining = (int) $todayDay->diff($dueDay)->days;

        if ($daysRemaining > max(0, $reminderDaysBefore)) {
            return new DeadlineEvaluationResult([], null);
        }

        $pendingStudents = [];
        foreach ($studentIds as $studentId) {
            if (! $this->hasSentNotification($existingNotifications, RevisionNotificationType::Reminder, $studentId)) {
                $pendingStudents[] = $studentId;
            }
        }

        return new DeadlineEvaluationResult(
            reminderRecipientIds: $pendingStudents,
            escalationRecipientId: null,
        );
    }

    /**
     * Catat hasil percobaan pengiriman pengingat atau eskalasi.
     */
    public function recordNotificationAttempt(
        RevisionNotificationType $type,
        int $recipientId,
        bool $succeeded,
        ?DateTimeImmutable $at = null,
    ): RevisionNotificationRecord {
        return new RevisionNotificationRecord(
            type: $type,
            recipientId: $recipientId,
            status: $succeeded ? RevisionNotificationStatus::Sent : RevisionNotificationStatus::Failed,
            sentAt: $at ?? new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')),
        );
    }

    /**
     * @param  list<RevisionNotificationRecord>  $notifications
     */
    private function hasSentNotification(
        array $notifications,
        RevisionNotificationType $type,
        int $recipientId,
    ): bool {
        foreach ($notifications as $notification) {
            if (
                $notification->type === $type
                && $notification->recipientId === $recipientId
                && $notification->isSent()
            ) {
                return true;
            }
        }

        return false;
    }

    private function toDate(DateTimeImmutable $dateTime, DateTimeZone $tz): DateTimeImmutable
    {
        return new DateTimeImmutable($dateTime->setTimezone($tz)->format('Y-m-d'), $tz);
    }
}
