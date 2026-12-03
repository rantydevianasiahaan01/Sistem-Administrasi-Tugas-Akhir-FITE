<?php

declare(strict_types=1);

// Disalin apa adanya dari Spesifikasi Kontrak Publik Modul 1 v1.0 (30 Nov 2026) §3.
// Bila berkas ini sudah ada di repo (pekerjaan F3), pakai yang di repo.

namespace App\Contracts\Modul1\Timeline;

use DateTimeImmutable;

final readonly class ActivityWindow
{
    public function __construct(
        public int $activityId,
        public string $name,
        public string $activityType,
        public ?int $stageId,
        public int $weekNumber,
        public ?DateTimeImmutable $normalOpenAt,
        public ?DateTimeImmutable $normalCloseAt,
        public ?DateTimeImmutable $extraOpenAt,
        public ?DateTimeImmutable $extraCloseAt,
        public WindowPhase $phase,
    ) {}
}
