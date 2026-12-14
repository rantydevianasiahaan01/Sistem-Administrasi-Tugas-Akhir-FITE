<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Fakes;

use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupLecturer;
use App\Contracts\Modul1\Groups\GroupMember;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Groups\GroupSummary;

final class FakeGroupAccessGate implements GroupAccessGate
{
    public function rolesIn(int $groupId, int $userId): array
    {
        return SampleData::rolesIn($groupId, $userId);
    }

    public function isMember(int $groupId, int $userId): bool
    {
        return $this->has($groupId, $userId, GroupRole::Member);
    }

    public function isPrimarySupervisor(int $groupId, int $userId): bool
    {
        return $this->has($groupId, $userId, GroupRole::PrimarySupervisor);
    }

    public function isSecondarySupervisor(int $groupId, int $userId): bool
    {
        return $this->has($groupId, $userId, GroupRole::SecondarySupervisor);
    }

    public function isExaminer(int $groupId, int $userId): bool
    {
        return $this->has($groupId, $userId, GroupRole::Examiner1)
            || $this->has($groupId, $userId, GroupRole::Examiner2);
    }

    public function isCoordinatorOf(int $groupId, int $userId): bool
    {
        return $this->has($groupId, $userId, GroupRole::Coordinator);
    }

    public function summary(int $groupId): GroupSummary
    {
        $g = SampleData::group($groupId)
            ?? throw ResourceNotFoundException::for('Kelompok', $groupId);

        $members = array_map(
            static fn (int $id): GroupMember => new GroupMember($id, SampleData::userName($id), SampleData::loginOf($id)),
            $g['members'],
        );

        $lecturers = [];
        if ($g['published']) {
            $lecturers[] = new GroupLecturer($g['primary'], SampleData::userName($g['primary']), GroupRole::PrimarySupervisor);
            $lecturers[] = new GroupLecturer($g['secondary'], SampleData::userName($g['secondary']), GroupRole::SecondarySupervisor);
            if ($g['examiners'] !== null) {
                $lecturers[] = new GroupLecturer($g['examiners'][0], SampleData::userName($g['examiners'][0]), GroupRole::Examiner1);
                $lecturers[] = new GroupLecturer($g['examiners'][1], SampleData::userName($g['examiners'][1]), GroupRole::Examiner2);
            }
        }

        return new GroupSummary(
            id: $groupId,
            name: $g['name'],
            officialCode: $g['code'],
            studyProgramId: SampleData::STUDY_PROGRAM_ID,
            periodId: SampleData::PERIOD_ID,
            currentTitle: $g['title'],
            roomStage: $g['room'],
            supervisorsPublished: $g['published'],
            members: $members,
            lecturers: $lecturers,
        );
    }

    public function summariesFor(int $userId, ?int $periodId = null): array
    {
        if ($periodId !== null && $periodId !== SampleData::PERIOD_ID) {
            return [];
        }

        $result = [];
        foreach (array_keys(SampleData::GROUPS) as $groupId) {
            $roles = array_diff(
                array_map(static fn (GroupRole $r): string => $r->value, SampleData::rolesIn($groupId, $userId)),
                [GroupRole::Coordinator->value, GroupRole::Baaf->value],
            );
            if ($roles !== []) {
                $result[] = $this->summary($groupId);
            }
        }

        return $result;
    }

    private function has(int $groupId, int $userId, GroupRole $role): bool
    {
        return in_array($role, SampleData::rolesIn($groupId, $userId), true);
    }
}
