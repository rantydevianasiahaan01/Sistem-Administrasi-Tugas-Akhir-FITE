<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grouping\Services;

use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Modules\Modul1\Features\Grouping\Models\Group;
use App\Modules\Modul1\Features\Grouping\Models\GroupLecturer;
use App\Modules\Modul1\Features\Grouping\Models\GroupMember;
use Illuminate\Routing\Router;

/**
 * Daftar kelompok milik dosen (Route API §7.3):
 * - Anak bimbingan (FR-M03-12): kelompok yang sudah dipublikasikan tempat dosen menjadi Pembimbing 1/2 aktif.
 * - Anak penguji (FR-M03-13, Should): kelompok tempat dosen menjadi Penguji 1/2 aktif (ditulis Modul 2
 *   lewat ExaminerAssignmentService). Baca saja.
 */
final class LecturerGroupsService
{
    public const SUPERVISOR_ROLES = ['supervisor_1', 'supervisor_2'];

    public const EXAMINER_ROLES = ['examiner_1', 'examiner_2'];

    public const ROLE_LABELS = [
        'supervisor_1' => 'Pembimbing 1', 'supervisor_2' => 'Pembimbing 2',
        'examiner_1' => 'Penguji 1', 'examiner_2' => 'Penguji 2',
    ];

    private const STAGE_LABELS = ['a' => 'Pengajuan judul', 'b' => 'Penetapan pembimbing', 'c' => 'Bimbingan berjalan'];

    public function __construct(
        private readonly PeriodReader $periods,
        private readonly Router $router,
    ) {}

    /**
     * @param  list<string>  $roles
     * @return list<array<string, mixed>>
     */
    public function forLecturer(int $lecturerId, array $roles, ?int $periodId = null): array
    {
        $held = GroupLecturer::query()->where('lecturer_id', $lecturerId)->where('is_active', true)
            ->whereIn('role', $roles)->get()->groupBy('ta_group_id');
        if ($held->isEmpty()) {
            return [];
        }

        $groups = Group::query()->whereIn('id', $held->keys())->where('is_published', true)
            ->when($periodId !== null, fn ($q) => $q->where('academic_period_id', $periodId))
            ->with(['activeMembers.student:id,name,username', 'activeLecturers.lecturer:id,name'])
            ->orderByDesc('academic_period_id')->orderBy('sequence_number')->get();

        $periodNames = [];
        $workspace = $this->router->has('m1.groups.workspace');

        return $groups->map(function (Group $g) use ($held, &$periodNames, $workspace) {
            $periodNames[$g->academic_period_id] ??= $this->periods->find($g->academic_period_id)?->name;
            $order = array_flip(array_keys(GroupLecturer::ROLE_MAP));
            $mine = $held->get($g->id)->pluck('role')->sortBy(fn ($r) => $order[$r] ?? 99)->values();

            return [
                'id' => $g->id,
                'name' => $g->name,
                'official_code' => $g->official_code,
                'current_title' => $g->current_title,
                'period' => ['id' => $g->academic_period_id, 'name' => $periodNames[$g->academic_period_id]],
                'my_roles' => $mine->all(),
                'my_role_labels' => $mine->map(fn ($r) => self::ROLE_LABELS[$r])->all(),
                'room_stage' => $g->room_stage,
                'status' => self::STAGE_LABELS[$g->room_stage] ?? $g->room_stage,
                'members' => $g->activeMembers->map(fn (GroupMember $m) => [
                    'id' => $m->student_id, 'name' => $m->student?->name, 'username' => $m->student?->username,
                ])->values()->all(),
                'lecturers' => $g->activeLecturers->sortBy(fn (GroupLecturer $l) => $order[$l->role] ?? 99)
                    ->map(fn (GroupLecturer $l) => [
                        'id' => $l->lecturer_id, 'name' => $l->lecturer?->name,
                        'role' => $l->role, 'role_label' => self::ROLE_LABELS[$l->role],
                    ])->values()->all(),
                'workspace_url' => $workspace ? route('m1.groups.workspace', $g->id) : null,
            ];
        })->values()->all();
    }
}
