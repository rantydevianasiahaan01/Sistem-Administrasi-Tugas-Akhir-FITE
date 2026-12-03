<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grouping\Services;

use App\Modules\Modul1\Contracts\Grouping\GroupReader;
use App\Modules\Modul1\Features\Grouping\Models\Group;

final class DatabaseGroupReader implements GroupReader
{
    public function groupIdsInProgram(int $studyProgramId, ?int $periodId = null): array
    {
        return Group::query()
            ->where('study_program_id', $studyProgramId)
            ->when($periodId !== null, fn ($q) => $q->where('academic_period_id', $periodId))
            ->orderBy('id')
            ->pluck('id')->map(fn ($id) => (int) $id)->all();
    }
}
