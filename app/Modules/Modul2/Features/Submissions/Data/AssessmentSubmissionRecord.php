<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Submissions\Data;

use DateTimeImmutable;

/**
 * Rekaman pengajuan asesmen kelompok per tahap tanpa tabel migrasi (mengikuti ERD v2.0).
 */
final readonly class AssessmentSubmissionRecord
{
    /**
     * @param  list<ApprovalStep>  $approvalChain
     * @param  list<SubmissionFileRecord>  $files
     * @param  list<GateCheckResult>  $gateChecks
     * @param  list<SubmissionHistoryEntry>  $history
     */
    public function __construct(
        public int $id,
        public int $groupId,
        public int $stageId,
        public int $attemptNo,
        public int $cycle,
        public SubmissionStatus $status,
        public array $approvalChain,
        public int $submittedBy,
        public string $submittedByName,
        public DateTimeImmutable $submittedAt,
        public ?string $note = null,
        public ?string $rejectedBy = null,
        public ?ApprovalStep $rejectedStep = null,
        public ?DateTimeImmutable $rejectedAt = null,
        public ?string $rejectionNote = null,
        public array $files = [],
        public array $gateChecks = [],
        public array $history = [],
    ) {}

    /**
     * Pengajuan aktif yang sedang berjalan atau sudah disetujui (mencegah pengajuan ganda BR-02).
     */
    public function isActiveInProgress(): bool
    {
        return in_array($this->status, [
            SubmissionStatus::PendingSupervisor,
            SubmissionStatus::PendingBaaf,
            SubmissionStatus::PendingCoordinator,
            SubmissionStatus::Approved,
        ], true);
    }

    public function latestGateCheck(): ?GateCheckResult
    {
        if ($this->gateChecks === []) {
            return null;
        }

        return $this->gateChecks[array_key_last($this->gateChecks)];
    }

    /**
     * @return list<SubmissionFileRecord>
     */
    public function currentCycleFiles(): array
    {
        return array_values(array_filter(
            $this->files,
            fn (SubmissionFileRecord $f): bool => $f->cycle === $this->cycle,
        ));
    }
}
