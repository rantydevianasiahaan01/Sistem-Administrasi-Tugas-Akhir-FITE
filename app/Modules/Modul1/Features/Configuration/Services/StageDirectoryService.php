<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Services;

use App\Modules\Modul1\Contracts\Configuration\StageDirectory;
use App\Modules\Modul1\Contracts\Configuration\StageRef;
use App\Modules\Modul1\Features\Configuration\Models\Stage;

/** Kontrak internal StageDirectory untuk fitur Timeline (validasi tahap kegiatan, impor). */
final class StageDirectoryService implements StageDirectory
{
    public function forPeriod(int $periodId): array
    {
        return Stage::query()->where('academic_period_id', $periodId)->orderBy('order')->get()
            ->map(fn (Stage $s) => $this->ref($s))->values()->all();
    }

    public function find(int $stageId): ?StageRef
    {
        $s = Stage::query()->find($stageId);

        return $s ? $this->ref($s) : null;
    }

    private function ref(Stage $s): StageRef
    {
        return new StageRef($s->id, $s->academic_period_id, $s->name, $s->order, $s->phase, $s->is_active, $s->parent_stage_id, $s->min_mom, $s->min_la);
    }
}
