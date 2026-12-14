<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\FinalGrades\Data;

/**
 * Rincian satu komponen nilai pada rekap nilai akhir untuk penelusuran Koordinator (AC-F10.2-03, AC-F10.2-04).
 */
final readonly class FinalGradeComponentBreakdown
{
    public function __construct(
        public string $code,
        public string $name,
        public float $weightPercent,
        public ?float $score,
        public ?float $weightedScore,
        public bool $isAvailable,
        public ?string $sourceStage = null,
    ) {}
}
