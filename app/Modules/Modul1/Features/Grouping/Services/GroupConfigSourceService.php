<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grouping\Services;

use App\Modules\Modul1\Contracts\Grouping\GroupConfigSource;
use App\Modules\Modul1\Contracts\Grouping\GroupPeriodRef;
use Illuminate\Support\Facades\DB;

/**
 * Implementasi kontrak internal GroupConfigSource milik fitur Grouping (pemilik ta_groups).
 * Ditulis bersama T4-34/T4-35 karena ConfigurationReader dan TimelineWindowService
 * membutuhkannya; serahkan ke pemilik fitur Grouping untuk ditinjau.
 */
final class GroupConfigSourceService implements GroupConfigSource
{
    public function periodOf(int $groupId): ?GroupPeriodRef
    {
        $row = DB::table('ta_groups')->select('id', 'study_program_id', 'academic_period_id')->where('id', $groupId)->first();

        return $row ? new GroupPeriodRef((int) $row->id, (int) $row->study_program_id, (int) $row->academic_period_id) : null;
    }

    public function configSnapshotOf(int $groupId): ?array
    {
        $json = DB::table('ta_groups')->where('id', $groupId)->value('config_snapshot');

        return $json === null ? null : (array) json_decode((string) $json, true, 512, JSON_THROW_ON_ERROR);
    }

    public function periodHasGroups(int $periodId): bool
    {
        return DB::table('ta_groups')->where('academic_period_id', $periodId)->exists();
    }
}
