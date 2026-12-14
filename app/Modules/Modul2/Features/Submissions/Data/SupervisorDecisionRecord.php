<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Submissions\Data;

use DateTimeImmutable;

/**
 * Rekaman riwayat keputusan Pembimbing 1 (Disetujui / Ditolak) untuk tabel Riwayat & modal Tinjau (F06.5, F06.6).
 */
final readonly class SupervisorDecisionRecord
{
    /**
     * @param  list<string>  $memberNames
     * @param  array<string, string>  $fileMarks
     * @param  list<SupervisorReviewFileRow>  $files
     * @param  list<string>  $rejectedFileLabels
     */
    public function __construct(
        public string $id,
        public int $submissionId,
        public int $cycle,
        public int $groupId,
        public string $groupCode,
        public string $title,
        public array $memberNames,
        public int $stageId,
        public string $stageName,
        public int $decidedByUserId,
        public string $decidedByName,
        public DateTimeImmutable $decidedAt,
        public bool $approved,
        public ?string $note = null,
        public array $fileMarks = [],
        public array $files = [],
        public array $rejectedFileLabels = [],
    ) {}
}
