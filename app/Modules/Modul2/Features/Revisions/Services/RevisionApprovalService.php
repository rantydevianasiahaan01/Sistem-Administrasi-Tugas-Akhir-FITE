<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Revisions\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Modules\Modul2\Features\Revisions\Data\RevisionApprovalDecision;
use App\Modules\Modul2\Features\Revisions\Data\RevisionApprovalResult;
use App\Modules\Modul2\Features\Revisions\Data\RevisionStatus;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Validation\ValidationException;

/**
 * F09.3: persetujuan revisi oleh Penguji 1, Penguji 2, Pembimbing 1, dan Pembimbing 2 (BR-15).
 *
 * - Setuju: catatan opsional; revisi selesai (completed) hanya bila keempat dosen menyetujui (AC-F09.3-01, AC-F09.3-03).
 * - Kembalikan: catatan wajib (422); status revisi menjadi returned dan membuka putaran baru (AC-F09.3-01, AC-F09.3-02).
 * - Keputusan hanya diterima bila status in_progress dan sudah ada kiriman (baris revision_submissions).
 * - Otorisasi (peran dosen pada kelompok) dipasang di Policy setelah GroupAccessGate dan tabel Modul 2 tersedia.
 */
final class RevisionApprovalService
{
    /** @var list<string> */
    public const DEFAULT_REQUIRED_ROLES = [
        'supervisor_1',
        'supervisor_2',
        'examiner_1',
        'examiner_2',
    ];

    /**
     * Setujui kiriman revisi pada putaran berjalan.
     *
     * @param  bool  $hasSubmission  sudah ada versi dokumen revisi yang diunggah mahasiswa
     * @param  array<string, RevisionApprovalDecision>  $existingDecisionsByRole  keputusan dosen lain pada putaran ini
     * @param  list<string>  $requiredRoles
     *
     * @throws RuleViolationException 409 bila tidak ada kiriman yang menunggu keputusan, peran tidak valid, atau sudah memutuskan
     */
    public function approve(
        RevisionStatus $currentStatus,
        bool $hasSubmission,
        string $lecturerRole,
        int $lecturerId,
        array $existingDecisionsByRole = [],
        ?string $note = null,
        array $requiredRoles = self::DEFAULT_REQUIRED_ROLES,
        ?DateTimeImmutable $at = null,
    ): RevisionApprovalResult {
        $this->assertCanDecide($currentStatus, $hasSubmission, $lecturerRole, $existingDecisionsByRole, $requiredRoles);

        $trimmedNote = $note !== null ? trim($note) : null;
        $normalizedNote = $trimmedNote === '' ? null : $trimmedNote;

        $decisions = $existingDecisionsByRole;
        $decisions[$lecturerRole] = RevisionApprovalDecision::Approved;

        $approvedRoles = [];
        foreach ($requiredRoles as $role) {
            if (($decisions[$role] ?? null) === RevisionApprovalDecision::Approved) {
                $approvedRoles[] = $role;
            }
        }

        $pendingRoles = array_values(array_diff($requiredRoles, $approvedRoles));
        $isCompleted = $pendingRoles === [];
        $nextStatus = $isCompleted ? RevisionStatus::Completed : RevisionStatus::InProgress;
        $timestamp = $at ?? new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));

        return new RevisionApprovalResult(
            from: $currentStatus,
            to: $nextStatus,
            decision: RevisionApprovalDecision::Approved,
            lecturerRole: $lecturerRole,
            lecturerId: $lecturerId,
            note: $normalizedNote,
            approvedRoles: $approvedRoles,
            pendingRoles: $pendingRoles,
            isCompleted: $isCompleted,
            requiresNewRound: false,
            decidedAt: $timestamp,
            completedAt: $isCompleted ? $timestamp : null,
            historyEntry: $this->buildHistoryEntry(
                at: $timestamp,
                by: $lecturerId,
                action: 'approve_revision',
                note: $normalizedNote,
                from: $currentStatus,
                to: $nextStatus,
            ),
        );
    }

    /**
     * Kembalikan revisi untuk perbaikan dengan catatan wajib (membuka putaran baru).
     *
     * @param  bool  $hasSubmission  sudah ada versi dokumen revisi yang diunggah mahasiswa
     * @param  array<string, RevisionApprovalDecision>  $existingDecisionsByRole  keputusan dosen lain pada putaran ini
     * @param  list<string>  $requiredRoles
     *
     * @throws ValidationException 422 bila catatan pengembalian kosong
     * @throws RuleViolationException 409 bila tidak ada kiriman yang menunggu keputusan, peran tidak valid, atau sudah memutuskan
     */
    public function requestChanges(
        RevisionStatus $currentStatus,
        bool $hasSubmission,
        string $lecturerRole,
        int $lecturerId,
        ?string $note,
        array $existingDecisionsByRole = [],
        array $requiredRoles = self::DEFAULT_REQUIRED_ROLES,
        ?DateTimeImmutable $at = null,
    ): RevisionApprovalResult {
        $trimmedNote = trim((string) $note);

        if ($trimmedNote === '') {
            throw ValidationException::withMessages([
                'note' => 'Catatan pengembalian revisi wajib diisi.',
            ]);
        }

        $this->assertCanDecide($currentStatus, $hasSubmission, $lecturerRole, $existingDecisionsByRole, $requiredRoles);

        $approvedRoles = [];
        foreach ($requiredRoles as $role) {
            if (($existingDecisionsByRole[$role] ?? null) === RevisionApprovalDecision::Approved) {
                $approvedRoles[] = $role;
            }
        }

        $pendingRoles = array_values(array_diff($requiredRoles, $approvedRoles));
        $timestamp = $at ?? new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));

        return new RevisionApprovalResult(
            from: $currentStatus,
            to: RevisionStatus::Returned,
            decision: RevisionApprovalDecision::Returned,
            lecturerRole: $lecturerRole,
            lecturerId: $lecturerId,
            note: $trimmedNote,
            approvedRoles: $approvedRoles,
            pendingRoles: $pendingRoles,
            isCompleted: false,
            requiresNewRound: true,
            decidedAt: $timestamp,
            completedAt: null,
            historyEntry: $this->buildHistoryEntry(
                at: $timestamp,
                by: $lecturerId,
                action: 'return_revision',
                note: $trimmedNote,
                from: $currentStatus,
                to: RevisionStatus::Returned,
            ),
        );
    }

    /**
     * @param  array<string, RevisionApprovalDecision>  $existingDecisionsByRole
     * @param  list<string>  $requiredRoles
     */
    private function assertCanDecide(
        RevisionStatus $currentStatus,
        bool $hasSubmission,
        string $lecturerRole,
        array $existingDecisionsByRole,
        array $requiredRoles,
    ): void {
        if ($currentStatus !== RevisionStatus::InProgress) {
            throw RuleViolationException::because([
                new Reason('revision_not_submitted', "Revisi berstatus {$currentStatus->label()} tidak dapat diputuskan."),
            ]);
        }

        if (! $hasSubmission) {
            throw RuleViolationException::because([
                new Reason('revision_not_submitted', 'Mahasiswa belum mengunggah dokumen revisi.'),
            ]);
        }

        if (! in_array($lecturerRole, $requiredRoles, true)) {
            throw RuleViolationException::because([
                new Reason('invalid_approver_role', "Peran {$lecturerRole} bukan penyetuju revisi pada kegiatan ini."),
            ]);
        }

        if (isset($existingDecisionsByRole[$lecturerRole])) {
            throw RuleViolationException::because([
                new Reason('already_decided_in_round', "Peran {$lecturerRole} sudah memberikan keputusan pada putaran revisi ini."),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function buildHistoryEntry(
        DateTimeImmutable $at,
        int $by,
        string $action,
        ?string $note,
        RevisionStatus $from,
        RevisionStatus $to,
    ): array {
        return [
            'at' => $at->format(DateTimeImmutable::ATOM),
            'by' => $by,
            'action' => $action,
            'note' => $note,
            'from' => $from->value,
            'to' => $to->value,
        ];
    }
}
