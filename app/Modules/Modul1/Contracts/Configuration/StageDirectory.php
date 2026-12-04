<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Contracts\Configuration;

/**
 * Kontrak internal (disediakan Configuration). Dipakai Timeline untuk memvalidasi tahap
 * pada kegiatan timeline dan mencocokkan nama tahap saat impor.
 */
interface StageDirectory
{
    /** @return list<StageRef> urut `order` */
    public function forPeriod(int $periodId): array;

    public function find(int $stageId): ?StageRef;
}
