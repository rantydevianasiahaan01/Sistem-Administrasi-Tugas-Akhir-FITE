<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Data;

/**
 * Rincian hasil perkalian skor × bobot satu butir rubrik tanpa pembulatan antara (AC-F08.5-01, AC-F08.5-04).
 */
final readonly class RubricItemBreakdown
{
    public function __construct(
        public string $code,
        public string $label,
        public float $weightPercent,
        public float $score,
        public float $weightedScore,
    ) {}
}
