<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grouping\Services;

use App\Modules\Modul1\Contracts\Grouping\GroupConfigSource;
use App\Modules\Modul1\Contracts\Grouping\GroupPeriodRef;
use App\Shared\Support\RequestMemo;
use Illuminate\Support\Facades\DB;

/**
 * Implementasi kontrak internal GroupConfigSource milik fitur Grouping (pemilik ta_groups).
 * Ditulis bersama T4-34/T4-35 karena ConfigurationReader dan TimelineWindowService
 * membutuhkannya; serahkan ke pemilik fitur Grouping untuk ditinjau.
 */
final class GroupConfigSourceService implements GroupConfigSource
{
    public function __construct(private readonly RequestMemo $memo) {}

    public function periodOf(int $groupId): ?GroupPeriodRef
    {
        return $this->memo->remember("group.period.$groupId", function () use ($groupId) {
            $row = DB::table('ta_groups')->select('id', 'study_program_id', 'academic_period_id')->where('id', $groupId)->first();

            return $row ? new GroupPeriodRef((int) $row->id, (int) $row->study_program_id, (int) $row->academic_period_id) : null;
        });
    }

    public function configSnapshotOf(int $groupId): ?array
    {
        return $this->memo->perGroup('group.config', $groupId, fn (array $ids) => DB::table('ta_groups')->whereIn('id', $ids)
            ->whereNotNull('config_snapshot')->pluck('config_snapshot', 'id')
            ->map(fn ($json) => (array) json_decode((string) $json, true, 512, JSON_THROW_ON_ERROR))->all());
    }

    public function periodHasGroups(int $periodId): bool
    {
        return DB::table('ta_groups')->where('academic_period_id', $periodId)->exists();
    }

    public function stageInSnapshots(int $periodId, int $stageId): bool
    {
        foreach (DB::table('ta_groups')->where('academic_period_id', $periodId)->whereNotNull('config_snapshot')->lazyById(200)->pluck('config_snapshot') as $json) {
            $snap = (array) json_decode((string) $json, true, 512, JSON_THROW_ON_ERROR);
            foreach ($snap['stages'] ?? [] as $s) {
                if ((int) ($s['id'] ?? 0) === $stageId) {
                    return true;
                }
            }
        }

        return false;
    }
}
