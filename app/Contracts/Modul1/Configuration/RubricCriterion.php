<?php

declare(strict_types=1);

// Disalin apa adanya dari Spesifikasi Kontrak Publik Modul 1 v1.0 (30 Nov 2026) §3.
// Bila berkas ini sudah ada di repo (pekerjaan F3), pakai yang di repo.

namespace App\Contracts\Modul1\Configuration;

final readonly class RubricCriterion
{
    public function __construct(
        public string $label,
        public ?string $description,
        public float $maxScore,
    ) {}
}
