<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Data;

/**
 * Masukan satu butir penilaian rubrik beserta bobotnya dari konfigurasi prodi (F08.5).
 */
final readonly class RubricItemScore
{
    public function __construct(
        public string $code,
        public string $label,
        public float $weightPercent,
        public float $score,
    ) {}
}
