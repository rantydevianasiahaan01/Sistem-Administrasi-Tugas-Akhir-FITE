<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grouping\Services;

use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupLecturer as GroupLecturerData;
use App\Contracts\Modul1\Groups\GroupMember as GroupMemberData;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Models\User;
use App\Modules\Modul1\Features\Grouping\Models\Group;
use App\Modules\Modul1\Features\Grouping\Models\GroupLecturer;
use App\Modules\Modul1\Features\Grouping\Models\GroupMember;

/**
 * Implementasi asli kontrak publik GroupAccessGate (Spesifikasi Kontrak §3.2).
 *
 * - Anggota: group_members aktif.
 * - Pembimbing/penguji: group_lecturers aktif DAN kelompok sudah dipublikasikan (ta_groups.is_published).
 * - Koordinator: akun Koordinator aktif dengan study_program_id = prodi kelompok (ERD v1.8, R1).
 * - BAAF: akun BAAF aktif (lintas prodi).
 * Urutan peran: anggota, P1, P2, penguji 1, penguji 2, Koordinator, BAAF (sama dengan Fake).
 */
final class DatabaseGroupAccessGate implements GroupAccessGate
{
    public function rolesIn(int $groupId, int $userId): array
    {
        $group = Group::query()->find($groupId, ['id', 'study_program_id', 'is_published']);
        if ($group === null) {
            return [];
        }

        $roles = [];
        if (GroupMember::query()->where('ta_group_id', $groupId)->where('student_id', $userId)->where('is_active', true)->exists()) {
            $roles[] = GroupRole::Member;
        }

        if ($group->is_published) {
            $held = GroupLecturer::query()
                ->where('ta_group_id', $groupId)->where('lecturer_id', $userId)->where('is_active', true)
                ->pluck('role')->all();
            foreach (GroupLecturer::ROLE_MAP as $role => $groupRole) {
                if (in_array($role, $held, true)) {
                    $roles[] = $groupRole;
                }
            }
        }

        $user = User::query()->find($userId, ['id', 'account_type', 'study_program_id', 'is_active']);
        if ($user?->isCoordinatorOf($group->study_program_id)) {
            $roles[] = GroupRole::Coordinator;
        }
        if ($user !== null && $user->isBaaf() && $user->is_active) {
            $roles[] = GroupRole::Baaf;
        }

        return $roles;
    }

    public function isMember(int $groupId, int $userId): bool
    {
        return GroupMember::query()->where('ta_group_id', $groupId)->where('student_id', $userId)->where('is_active', true)->exists();
    }

    public function isPrimarySupervisor(int $groupId, int $userId): bool
    {
        return $this->holds($groupId, $userId, ['supervisor_1']);
    }

    public function isSecondarySupervisor(int $groupId, int $userId): bool
    {
        return $this->holds($groupId, $userId, ['supervisor_2']);
    }

    public function isExaminer(int $groupId, int $userId): bool
    {
        return $this->holds($groupId, $userId, ['examiner_1', 'examiner_2']);
    }

    public function isCoordinatorOf(int $groupId, int $userId): bool
    {
        $programId = Group::query()->whereKey($groupId)->value('study_program_id');
        if ($programId === null) {
            return false;
        }

        return (bool) User::query()->find($userId, ['id', 'account_type', 'study_program_id', 'is_active'])
            ?->isCoordinatorOf((int) $programId);
    }

    public function summary(int $groupId): GroupSummary
    {
        $group = Group::query()->find($groupId)
            ?? throw ResourceNotFoundException::for('Kelompok', $groupId);

        return $this->toSummary($group);
    }

    public function summariesFor(int $userId, ?int $periodId = null): array
    {
        $memberOf = GroupMember::query()->where('student_id', $userId)->where('is_active', true)->select('ta_group_id');
        $lecturerOf = GroupLecturer::query()->where('lecturer_id', $userId)->where('is_active', true)->select('ta_group_id');

        return Group::query()
            ->where(fn ($q) => $q->whereIn('id', $memberOf)
                ->orWhere(fn ($w) => $w->where('is_published', true)->whereIn('id', $lecturerOf)))
            ->when($periodId !== null, fn ($q) => $q->where('academic_period_id', $periodId))
            ->orderBy('id')
            ->get()
            ->map(fn (Group $g) => $this->toSummary($g))
            ->values()->all();
    }

    public function toSummary(Group $group): GroupSummary
    {
        $members = $group->activeMembers()->with('student:id,name,username')->get()
            ->map(fn (GroupMember $m) => new GroupMemberData($m->student_id, (string) $m->student?->name, (string) $m->student?->username))
            ->values()->all();

        $lecturers = [];
        if ($group->is_published) {
            $order = array_flip(array_keys(GroupLecturer::ROLE_MAP));
            $lecturers = $group->activeLecturers()->with('lecturer:id,name')->get()
                ->sortBy(fn (GroupLecturer $l) => $order[$l->role] ?? 99)
                ->map(fn (GroupLecturer $l) => new GroupLecturerData($l->lecturer_id, (string) $l->lecturer?->name, $l->groupRole()))
                ->values()->all();
        }

        return new GroupSummary(
            id: $group->id,
            name: $group->name,
            officialCode: $group->official_code,
            studyProgramId: $group->study_program_id,
            periodId: $group->academic_period_id,
            currentTitle: $group->current_title,
            roomStage: $group->room_stage,
            supervisorsPublished: $group->is_published,
            members: $members,
            lecturers: $lecturers,
        );
    }

    /** @param list<string> $roles nilai group_lecturers.role */
    private function holds(int $groupId, int $userId, array $roles): bool
    {
        return GroupLecturer::query()
            ->join('ta_groups', 'ta_groups.id', '=', 'group_lecturers.ta_group_id')
            ->where('group_lecturers.ta_group_id', $groupId)
            ->where('group_lecturers.lecturer_id', $userId)
            ->where('group_lecturers.is_active', true)
            ->where('ta_groups.is_published', true)
            ->whereIn('group_lecturers.role', $roles)
            ->exists();
    }
}
