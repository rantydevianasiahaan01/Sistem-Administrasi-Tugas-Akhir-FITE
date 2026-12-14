<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grouping\Services;

use App\Contracts\Modul1\Configuration\ConfigurationReader;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Beban bimbingan dosen (FR-M03-06, Route API GET /lecturers/{lecturer}/supervision-load): kelompok aktif sebagai
 * Pembimbing 1/2 dalam satu periode, dibanding kuota prodi (`lecturer_quota` {count, per: group|student}, null = tanpa batas).
 */
final class SupervisionLoad
{
    public function __construct(private readonly ConfigurationReader $config) {}

    /** @return array{groups:int, students:int} */
    public function load(int $lecturerId, int $periodId, ?int $exceptGroupId = null): array
    {
        $ids = DB::table('group_lecturers as gl')->join('ta_groups as g', 'g.id', '=', 'gl.ta_group_id')
            ->where('gl.lecturer_id', $lecturerId)->where('gl.is_active', true)->whereIn('gl.role', ['supervisor_1', 'supervisor_2'])
            ->where('g.academic_period_id', $periodId)->when($exceptGroupId, fn ($q) => $q->where('g.id', '!=', $exceptGroupId))
            ->distinct()->pluck('g.id');

        return ['groups' => $ids->count(),
            'students' => $ids->isEmpty() ? 0 : DB::table('group_members')->whereIn('ta_group_id', $ids)->where('is_active', true)->count()];
    }

    /** @return array{count:int, per:string}|null */
    public function quotaForGroup(int $groupId): ?array
    {
        try {
            $q = $this->config->snapshotForGroup($groupId)->parameters['lecturer_quota'] ?? null;
        } catch (Throwable) {
            return null;
        }

        return is_array($q) && (int) ($q['count'] ?? 0) > 0 ? ['count' => (int) $q['count'], 'per' => ($q['per'] ?? 'group') === 'student' ? 'student' : 'group'] : null;
    }

    /** Apakah menambah kelompok ini ke dosen melewati kuota? */
    public function exceeds(int $lecturerId, int $groupId): bool
    {
        $quota = $this->quotaForGroup($groupId);
        if ($quota === null) {
            return false;
        }
        $g = DB::table('ta_groups')->where('id', $groupId)->first(['academic_period_id']);
        $load = $this->load($lecturerId, (int) $g->academic_period_id, $groupId);
        $add = $quota['per'] === 'student' ? DB::table('group_members')->where('ta_group_id', $groupId)->where('is_active', true)->count() : 1;

        return ($quota['per'] === 'student' ? $load['students'] : $load['groups']) + $add > $quota['count'];
    }
}
