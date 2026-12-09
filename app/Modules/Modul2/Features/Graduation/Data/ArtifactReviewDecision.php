<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Graduation\Data;

use DateTimeImmutable;

/**
 * Satu keputusan Pembimbing 1 atas artefak akhir kelompok (baris "Riwayat · Sidang TA-II" dan modal Tinjau).
 * Dibaca dari decision_history final_artifacts: entri approve/return oleh dosen yang sama dalam satu pemrosesan.
 */
final readonly class ArtifactReviewDecision
{
    /**
     * @param  list<string>  $memberNames
     * @param  list<ArtifactReviewFile>  $files
     * @param  array<string, 'setujui'|'tolak'>  $fileMarks
     */
    public function __construct(
        public string $id,
        public int $groupId,
        public string $groupCode,
        public string $title,
        public array $memberNames,
        public DateTimeImmutable $decidedAt,
        public bool $approved,
        public ?string $note,
        public string $decidedByName,
        public array $files,
        public array $fileMarks,
    ) {}
}
