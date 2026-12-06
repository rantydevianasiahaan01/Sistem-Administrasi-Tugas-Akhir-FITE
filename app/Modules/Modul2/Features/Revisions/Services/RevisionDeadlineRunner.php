<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Revisions\Services;

use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Modules\Modul2\Features\Revisions\Data\RevisionNotificationRecord;
use App\Modules\Modul2\Features\Revisions\Data\RevisionNotificationType;
use App\Modules\Modul2\Features\Revisions\Data\RevisionStatus;
use App\Modules\Modul2\Features\Revisions\Models\Revision;
use App\Modules\Modul2\Features\Revisions\Models\RevisionNotification;
use Carbon\CarbonImmutable;
use Throwable;

/**
 * F09.4: pemeriksaan harian tenggat revisi (dijalankan penjadwal waktu).
 * Aturan kapan pengingat dan eskalasi dikirim ada di RevisionDeadlineService::evaluate; kelas ini membaca revisi
 * dari PostgreSQL (Ketua Sidang dari lembar masukan Pembimbing 1), mengirim notifikasi, lalu mencatat hasilnya di revision_notifications. Pengiriman yang gagal
 * dicatat "failed" dan otomatis dicoba lagi pada pemeriksaan berikutnya (yang berhasil tidak dikirim dua kali).
 */
final class RevisionDeadlineRunner
{
    public function __construct(
        private readonly RevisionDeadlineService $rules,
        private readonly RevisionWorkspace $workspace,
        private readonly GroupAccessGate $gate,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * @return array{checked: int, reminders: int, escalations: int, failures: int}
     */
    public function run(?CarbonImmutable $today = null): array
    {
        $today ??= CarbonImmutable::now('Asia/Jakarta');
        $summary = ['checked' => 0, 'reminders' => 0, 'escalations' => 0, 'failures' => 0];

        $revisions = Revision::query()->with('notifications')
            ->where('status', '!=', RevisionStatus::Completed->value)->whereNotNull('due_date')->orderBy('id')->get();

        foreach ($revisions as $revision) {
            $summary['checked']++;
            $group = $this->gate->summary($revision->ta_group_id);
            // Ketua Sidang = Pembimbing 1 pemilik lembar masukan aktif (sumber yang sama dengan otorisasi penetapan tenggat).
            $chair = collect($this->workspace->lecturers($revision))->firstWhere('role', RevisionDeadlineService::CHAIR_ROLE);

            if ($chair === null) {
                continue;
            }

            $result = $this->rules->evaluate(
                dueDate: CarbonImmutable::instance($revision->due_date)->toDateTimeImmutable(),
                status: $revision->status,
                hasSubmission: $revision->status === RevisionStatus::InProgress && $revision->submissions()->exists(),
                today: $today->toDateTimeImmutable(),
                studentIds: array_map(fn ($m): int => $m->studentId, $group->members),
                chairId: $chair['id'],
                existingNotifications: $revision->notifications->map(fn (RevisionNotification $n): RevisionNotificationRecord => new RevisionNotificationRecord(
                    $n->type, $n->recipient_id, $n->status, CarbonImmutable::instance($n->sent_at)->toDateTimeImmutable(),
                ))->all(),
            );

            $tanggal = CarbonImmutable::instance($revision->due_date)->locale('id')->translatedFormat('j F Y');

            foreach ($result->reminderRecipientIds as $studentId) {
                $sisa = (int) $today->startOfDay()->diffInDays(CarbonImmutable::instance($revision->due_date)->startOfDay(), false);
                $this->send($revision, RevisionNotificationType::Reminder, $studentId, new NotificationData(
                    type: 'revision_due_reminder',
                    title: 'Tenggat revisi mendekat',
                    body: 'Tenggat revisi Anda '.$tanggal.($sisa > 0 ? " ({$sisa} hari lagi)" : ' (hari ini)').'. Unggah revisi beserta tanggapan atas lembar masukan dosen.',
                    routeName: 'm2.revisions.index',
                    groupId: $revision->ta_group_id,
                    dedupeKey: "revision-reminder-{$revision->id}-{$studentId}",
                ), $summary);
            }

            if ($result->shouldSendEscalation()) {
                $this->send($revision, RevisionNotificationType::Escalation, (int) $result->escalationRecipientId, new NotificationData(
                    type: 'revision_overdue',
                    title: 'Revisi melewati tenggat',
                    body: "Revisi kelompok {$group->name} belum selesai dan melewati tenggat {$tanggal}.",
                    routeName: 'm2.revisions.approvals',
                    groupId: $revision->ta_group_id,
                    dedupeKey: "revision-escalation-{$revision->id}",
                ), $summary);
            }
        }

        return $summary;
    }

    /**
     * @param  array{checked: int, reminders: int, escalations: int, failures: int}  $summary
     */
    private function send(Revision $revision, RevisionNotificationType $type, int $recipientId, NotificationData $data, array &$summary): void
    {
        try {
            $this->notifications->notify($recipientId, $data);
            $succeeded = true;
        } catch (Throwable $e) {
            report($e);
            $succeeded = false;
        }

        $record = $this->rules->recordNotificationAttempt($type, $recipientId, $succeeded);

        $revision->notifications()->create([
            'type' => $record->type,
            'recipient_id' => $record->recipientId,
            'status' => $record->status,
            'sent_at' => $record->sentAt,
        ]);

        if (! $succeeded) {
            $summary['failures']++;

            return;
        }

        $summary[$type === RevisionNotificationType::Reminder ? 'reminders' : 'escalations']++;
    }
}
