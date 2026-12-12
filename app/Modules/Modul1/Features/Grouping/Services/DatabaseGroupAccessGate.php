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
use App\Shared\Support\RequestMemo;

/**
 * Implementasi asli kontrak publik GroupAccessGate (Spesifikasi Kontrak §3.2).
 *
 * - Anggota: group_members aktif DAN kelompok sudah dipublikasikan ke anggota (ta_groups.group_published_at).
 * - Pembimbing/penguji: group_lecturers aktif DAN kelompok sudah dipublikasikan (ta_groups.is_published).
 * - Koordinator: akun Koordinator aktif dengan study_program_id = prodi kelompok (ERD v1.8, R1).
 * - BAAF: akun BAAF aktif (lintas prodi).
 * Urutan peran: anggota, P1, P2, penguji 1, penguji 2, Koordinator, BAAF (sama dengan Fake).
 */
final class DatabaseGroupAccessGate implements GroupAccessGate
{
    public function __construct(private readonly RequestMemo $memo) {}

    public function rolesIn(int $groupId, int $userId): array
    {
        $group = $this->group($groupId);
        if ($group === null) {
            return [];
        }

        $roles = [];
        if ($this->isMember($groupId, $userId)) {
            $roles[] = GroupRole::Member;
        }

        if ($group->is_published) {
            $held = $group->activeLecturers->where('lecturer_id', $userId)->pluck('role')->all();
            foreach (GroupLecturer::ROLE_MAP as $role => $groupRole) {
                if (in_array($role, $held, true)) {
                    $roles[] = $groupRole;
                }
            }
        }

        $user = $this->user($userId);
        if ($user?->isCoordinatorOf($group->study_program_id)) {
            $roles[] = GroupRole::Coordinator;
        }
        if ($user !== null && $user->isBaaf() && $user->is_active) {
            $roles[] = GroupRole::Baaf;
        }

        return $roles;
    }

    /** Kelompok berstatus Draf (belum dipublikasikan Koordinator TA) belum memberi akses ke anggotanya. */
    public function isMember(int $groupId, int $userId): bool
    {
        $group = $this->group($groupId);

        return $group !== null && ! $group->isDraft() && $group->activeMembers->contains('student_id', $userId);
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
        $group = $this->group($groupId);

        return $group !== null && (bool) $this->user($userId)?->isCoordinatorOf((int) $group->study_program_id);
    }

    public function summary(int $groupId): GroupSummary
    {
        return $this->memo->remember("group.summary.$groupId", fn () => $this->toSummary(
            $this->group($groupId) ?? throw ResourceNotFoundException::for('Kelompok', $groupId)));
    }

    public function summariesFor(int $userId, ?int $periodId = null): array
    {
        return $this->memo->remember("group.summaries.$userId.".($periodId ?? 'all'), function () use ($userId, $periodId) {
            $memberOf = GroupMember::query()->where('student_id', $userId)->where('is_active', true)->select('ta_group_id');
            $lecturerOf = GroupLecturer::query()->where('lecturer_id', $userId)->where('is_active', true)->select('ta_group_id');

            return Group::query()
                ->with(['activeMembers.student:id,name,username', 'activeLecturers.lecturer:id,name'])
                ->where(fn ($q) => $q->where(fn ($m) => $m->whereIn('id', $memberOf)->whereNotNull('group_published_at'))
                    ->orWhere(fn ($w) => $w->where('is_published', true)->whereIn('id', $lecturerOf)))
                ->when($periodId !== null, fn ($q) => $q->where('academic_period_id', $periodId))
                ->orderBy('id')
                ->get()
                ->map(function (Group $g) {
                    $this->memo->remember("group.{$g->id}", fn () => $g); // snapshot akses ikut terisi

                    return $this->memo->remember("group.summary.{$g->id}", fn () => $this->toSummary($g));
                })
                ->values()->all();
        });
    }

    public function toSummary(Group $group): GroupSummary
    {
        $group->loadMissing(['activeMembers.student:id,name,username', 'activeLecturers.lecturer:id,name']);
        $members = $group->activeMembers
            ->map(fn (GroupMember $m) => new GroupMemberData($m->student_id, (string) $m->student?->name, (string) $m->student?->username))
            ->values()->all();

        $lecturers = [];
        if ($group->is_published) {
            $order = array_flip(array_keys(GroupLecturer::ROLE_MAP));
            $lecturers = $group->activeLecturers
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
        $group = $this->group($groupId);

        return $group !== null && $group->is_published
            && $group->activeLecturers->contains(fn (GroupLecturer $l) => (int) $l->lecturer_id === $userId && in_array($l->role, $roles, true));
    }

    /**
     * Daftarkan id kelompok yang kemungkinan besar akan diringkas (dipanggil DatabaseGroupReader). Belum ada query:
     * baru saat salah satunya dibutuhkan, semua yang terdaftar dimuat sekaligus (menghindari N+1 di halaman daftar).
     *
     * @param  list<int>  $ids
     */
    public function expect(array $ids): void
    {
        $pending = $this->memo->remember('group.batch', fn () => new \ArrayObject);
        foreach ($ids as $id) {
            $pending[$id] = true;
        }
    }

    /** Snapshot kelompok + anggota & dosen aktif, sekali per request (dikosongkan saat ada query tulis). */
    private function group(int $groupId): ?Group
    {
        return $this->memo->remember("group.$groupId", function () use ($groupId) {
            $pending = $this->memo->remember('group.batch', fn () => new \ArrayObject);
            $ids = isset($pending[$groupId]) ? array_keys($pending->getArrayCopy()) : [$groupId];
            $loaded = Group::query()->with(['activeMembers.student:id,name,username', 'activeLecturers.lecturer:id,name'])
                ->whereIn('id', $ids)->get()->keyBy('id');
            foreach ($ids as $id) {
                unset($pending[$id]);
                if ($id !== $groupId) {
                    $this->memo->remember("group.$id", fn () => $loaded->get($id));
                }
            }

            return $loaded->get($groupId);
        });
    }

    private function user(int $userId): ?User
    {
        return $this->memo->remember("user.access.$userId", fn () => User::query()->find($userId, ['id', 'account_type', 'study_program_id', 'is_active']));
    }
}
