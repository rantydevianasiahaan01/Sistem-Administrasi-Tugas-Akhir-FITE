<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Data;

use DateTimeImmutable;

/**
 * Hasil pengiriman berita acara (versi baru) oleh Ketua Sidang (F08.6).
 */
final readonly class MinutesSubmissionResult
{
    /**
     * @param  list<StudentDecisionResult>  $results
     * @param  list<string>  $pendingEndorsementRoles
     * @param  array<string, mixed>  $historyEntry
     */
    public function __construct(
        public int $version,
        public MinutesStatus $status,
        public MinutesOutcome $outcome,
        public MinutesFollowUp $followUp,
        public ?string $notes,
        public array $results,
        public array $pendingEndorsementRoles,
        public DateTimeImmutable $decidedAt,
        public int $decidedBy,
        public array $historyEntry,
    ) {}
}
