<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\FinalGrades\Data;

/**
 * Masukan satu komponen nilai fase beserta bobotnya dari konfigurasi prodi (F10.2).
 */
final readonly class FinalGradeComponentInput
{
    public function __construct(
        public string $code,
        public string $name,
        public float $weightPercent,
        public ?float $score,
        public ?string $sourceStage = null,
    ) {}
}
