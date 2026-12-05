<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Revisions\Data;

use DateTimeImmutable;

/**
 * Hasil keputusan persetujuan atau pengembalian revisi oleh satu dosen panitia (F09.3).
 */
final readonly class RevisionApprovalResult
{
    /**
     * @param  list<string>  $approvedRoles
     * @param  list<string>  $pendingRoles
     * @param  array<string, mixed>  $historyEntry
     */
    public function __construct(
        public RevisionStatus $from,
        public RevisionStatus $to,
        public RevisionApprovalDecision $decision,
        public string $lecturerRole,
        public int $lecturerId,
        public ?string $note,
        public array $approvedRoles,
        public array $pendingRoles,
        public bool $isCompleted,
        public bool $requiresNewRound,
        public DateTimeImmutable $decidedAt,
        public ?DateTimeImmutable $completedAt,
        public array $historyEntry,
    ) {}
}
