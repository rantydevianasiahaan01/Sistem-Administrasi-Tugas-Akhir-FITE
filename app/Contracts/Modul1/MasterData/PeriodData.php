<?php

declare(strict_types=1);

// Disalin apa adanya dari Spesifikasi Kontrak Publik Modul 1 v1.0 (30 Nov 2026) §3.
// Bila berkas ini sudah ada di repo (pekerjaan F3), pakai yang di repo.

namespace App\Contracts\Modul1\MasterData;

use DateTimeImmutable;

final readonly class PeriodData
{
    public function __construct(
        public int $id,
        public int $studyProgramId,
        public string $name,
        public string $semester,
        public DateTimeImmutable $startDate,
        public DateTimeImmutable $endDate,
        public bool $isActive,
    ) {}
}
