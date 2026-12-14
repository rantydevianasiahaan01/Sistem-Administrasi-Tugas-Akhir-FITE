<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Contracts\Configuration;

final readonly class StageRef
{
    public function __construct(
        public int $id,
        public int $periodId,
        public string $name,
        public int $order,
        public string $phase,
        public bool $isActive,
        /** Tahap utama: null; sub-tahap (tahapan menuju tahap utama, 12 Des 2026): id tahap utamanya. */
        public ?int $parentId = null,
        /** Syarat kesiapan maju tahap: minimum MoM disetujui (null = parameter min_guidance) dan LA tervalidasi (null = tidak disyaratkan). */
        public ?int $minMom = null,
        public ?int $minLa = null,
    ) {}
}
