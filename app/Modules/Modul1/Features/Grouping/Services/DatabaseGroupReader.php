<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grouping\Services;

use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Modules\Modul1\Contracts\Grouping\GroupReader;
use App\Modules\Modul1\Features\Grouping\Models\Group;
use App\Shared\Support\RequestMemo;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class DatabaseGroupReader implements GroupReader
{
    public function __construct(private readonly RequestMemo $memo) {}

    public function groupIdsInProgram(int $studyProgramId, ?int $periodId = null): array
    {
        $ids = $this->memo->remember("group.ids.$studyProgramId.".($periodId ?? 'all'), fn () => Group::query()
            ->where('study_program_id', $studyProgramId)
            ->when($periodId !== null, fn ($q) => $q->where('academic_period_id', $periodId))
            ->orderBy('id')
            ->pluck('id')->map(fn ($id) => (int) $id)->all());
        // Pemanggil hampir selalu meringkas kelompok-kelompok ini: muat sekaligus saat yang pertama dibutuhkan.
        $this->memo->listGroups($ids);
        $gate = app(GroupAccessGate::class);
        if ($gate instanceof DatabaseGroupAccessGate) {
            $gate->expect($ids);
        }

        return $ids;
    }

    public function countAwaitingSupervisors(int $studyProgramId, int $periodId): int
    {
        return Group::query()->where('study_program_id', $studyProgramId)->where('academic_period_id', $periodId)
            ->whereNotNull('current_title')->where('is_published', false)->count();
    }

    public function supervisorsPublishedAt(int $groupId): ?\DateTimeImmutable
    {
        $at = $this->memo->perGroup('group.supervisors_published_at', $groupId, fn (array $ids) => DB::table('ta_groups')
            ->whereIn('id', $ids)->where('is_published', true)->whereNotNull('published_at')->pluck('published_at', 'id')->all());

        return $at !== null ? CarbonImmutable::parse($at) : null;
    }
}
