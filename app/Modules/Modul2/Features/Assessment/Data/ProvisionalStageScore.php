<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Data;

/**
 * Nilai sementara kegiatan dari gabungan komponen sidang (NS) dan bimbingan (NB) (AC-F08.5-02).
 */
final readonly class ProvisionalStageScore
{
    /**
     * @param  array<string, ?float>  $componentScores
     * @param  list<string>  $missingComponents
     */
    public function __construct(
        public int $studentId,
        public array $componentScores,
        public array $missingComponents,
        public bool $isComplete,
        public ?float $score,
    ) {}
}
