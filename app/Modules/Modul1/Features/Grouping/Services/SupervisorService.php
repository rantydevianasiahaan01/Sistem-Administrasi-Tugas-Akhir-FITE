<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grouping\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Contracts\Grouping\GroupTitleWriter;
use App\Modules\Modul1\Contracts\Grouping\SupervisorAssignmentService;
use App\Modules\Modul1\Features\Grouping\Models\Group;
use App\Modules\Modul1\Features\Grouping\Models\GroupLecturer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Penetapan dan publikasi pembimbing (FR-M03-04; Route API §7.3).
 *
 * - Pembimbing 1 wajib, Pembimbing 2 opsional; keduanya Dosen aktif prodi kelompok (422),
 *   P1 ≠ P2 (409; indeks unik group_lecturers_one_role_per_lecturer sebagai lapis terakhir).
 * - Penetapan belum publik: GroupAccessGate baru menghitung peran setelah publikasi.
 * - Penetapan/penggantian hanya sebelum publikasi; setelahnya lewat pengajuan perubahan (M03-09).
 * - Publikasi butuh Pembimbing 1 aktif; ruang kelompok naik ke tahap (c); anggota dan
 *   pembimbing diberi notifikasi.
 */
final class SupervisorService implements GroupTitleWriter, SupervisorAssignmentService
{
    private const SUPERVISOR_ROLES = ['supervisor_1', 'supervisor_2'];

    public function __construct(
        private readonly NotificationService $notifications,
        private readonly SupervisionLoad $load,
    ) {}

    public function assign(
        int $groupId,
        int $primaryId,
        ?int $secondaryId,
        int $actorId,
        ?int $sourceProposalId = null,
        ?string $quotaOverrideReason = null,
    ): void {
        DB::transaction(function () use ($groupId, $primaryId, $secondaryId, $actorId, $sourceProposalId, $quotaOverrideReason) {
            $group = Group::query()->lockForUpdate()->findOrFail($groupId);
            if ($group->is_published) {
                throw new RuleViolationException('Pembimbing sudah dipublikasikan dan tidak dapat diganti di sini.', [
                    new Reason('supervisors_published', 'Ajukan pergantian pembimbing lewat pengajuan perubahan kelompok.'),
                ]);
            }
            if ($secondaryId !== null && $secondaryId === $primaryId) {
                throw new RuleViolationException('Pembimbing 1 dan Pembimbing 2 harus dosen yang berbeda.', [
                    new Reason('same_supervisor', 'Pilih dosen lain sebagai Pembimbing 2.'),
                ]);
            }
            $this->assertLecturer($primaryId, $group->study_program_id, 'primary_id');
            if ($secondaryId !== null) {
                $this->assertLecturer($secondaryId, $group->study_program_id, 'secondary_id');
            }

            // Kuota dosen (FR-M03-06 AC2): melebihi kuota hanya dengan alasan yang dicatat.
            if (trim((string) $quotaOverrideReason) === '') {
                foreach (array_filter([$primaryId, $secondaryId]) as $lecturerId) {
                    if ($this->load->exceeds($lecturerId, $groupId)) {
                        $name = (string) DB::table('users')->where('id', $lecturerId)->value('name');
                        throw new RuleViolationException("$name sudah mencapai kuota bimbingan.", [
                            new Reason('quota_exceeded', 'Isi alasan melebihi kuota untuk tetap menetapkan dosen ini.'),
                        ]);
                    }
                }
            }

            $now = now();
            GroupLecturer::query()->where('ta_group_id', $groupId)->whereIn('role', self::SUPERVISOR_ROLES)
                ->where('is_active', true)->update(['is_active' => false, 'revoked_at' => $now, 'updated_at' => $now]);

            foreach (array_filter(['supervisor_1' => $primaryId, 'supervisor_2' => $secondaryId]) as $role => $lecturerId) {
                GroupLecturer::query()->create([
                    'ta_group_id' => $groupId, 'lecturer_id' => $lecturerId, 'role' => $role,
                    'source_proposal_id' => $role === 'supervisor_1' ? $sourceProposalId : null,
                    'assigned_by' => $actorId, 'assigned_at' => $now, 'is_active' => true,
                    'quota_override_reason' => $quotaOverrideReason,
                ]);
            }
        });
    }

    public function setTitle(int $groupId, string $title): void
    {
        $group = Group::query()->findOrFail($groupId);
        $group->current_title = $title;
        if ($group->room_stage === 'a') {
            $group->room_stage = 'b';
        }
        $group->save();
    }

    /** @throws RuleViolationException belum ada Pembimbing 1 aktif */
    public function publish(Group $group): Group
    {
        if ($group->is_published) {
            return $group;
        }

        $published = DB::transaction(function () use ($group) {
            $locked = Group::query()->lockForUpdate()->findOrFail($group->id);
            if ($locked->is_published) {
                return false;
            }
            if (! $this->hasPrimary($locked->id)) {
                throw new RuleViolationException("Kelompok {$locked->name} belum punya Pembimbing 1.", [
                    new Reason('supervisor_missing', 'Setujui usulan judul atau tetapkan pembimbing lebih dulu.'),
                ]);
            }
            $locked->forceFill(['is_published' => true, 'published_at' => now(), 'room_stage' => 'c'])->save();

            return true;
        });

        if ($published) {
            $this->notifications->notifyGroup(
                $group->id,
                [GroupRole::Member, GroupRole::PrimarySupervisor, GroupRole::SecondarySupervisor],
                new NotificationData(
                    type: 'supervisors_published',
                    title: 'Pembimbing kelompok dipublikasikan',
                    body: "Pembimbing kelompok {$group->name} sudah ditetapkan dan dipublikasikan.",
                    routeName: 'm1.groups.title',
                    routeParams: ['group' => $group->id],
                    groupId: $group->id,
                    dedupeKey: "supervisors_published:{$group->id}",
                ),
            );
        }

        return $group->refresh();
    }

    /**
     * Publikasi massal (POST /supervisor-mappings/publish). Kelompok prodi lain dan yang
     * belum punya Pembimbing 1 dilaporkan, tidak menggagalkan yang lain.
     *
     * @param  list<int>  $groupIds
     * @return array{published: list<int>, skipped: list<array{group_id: int, code: string, message: string}>}
     */
    public function publishMany(int $studyProgramId, array $groupIds): array
    {
        $result = ['published' => [], 'skipped' => []];
        foreach (array_values(array_unique(array_map('intval', $groupIds))) as $id) {
            $group = Group::query()->find($id);
            if ($group === null || $group->study_program_id !== $studyProgramId) {
                $result['skipped'][] = ['group_id' => $id, 'code' => 'group_not_found', 'message' => 'Kelompok tidak ditemukan di prodi ini.'];

                continue;
            }
            try {
                $this->publish($group);
                $result['published'][] = $id;
            } catch (RuleViolationException $e) {
                $result['skipped'][] = ['group_id' => $id, 'code' => $e->reasons[0]->code ?? 'rule_violation', 'message' => $e->getMessage()];
            }
        }

        return $result;
    }

    public function loadFor(int $lecturerId, int $groupId): array
    {
        $quota = $this->load->quotaForGroup($groupId);
        $period = (int) DB::table('ta_groups')->where('id', $groupId)->value('academic_period_id');
        $l = $this->load->load($lecturerId, $period, $groupId);
        $per = $quota['per'] ?? 'group';
        $load = $per === 'student' ? $l['students'] : $l['groups'];

        return ['load' => $load, 'quota' => $quota['count'] ?? null, 'per' => $per,
            'full' => $quota !== null && $this->load->exceeds($lecturerId, $groupId)];
    }

    public function assignedSupervisors(array $groupIds): array
    {
        if ($groupIds === []) {
            return [];
        }

        return DB::table('group_lecturers as gl')->join('users as u', 'u.id', '=', 'gl.lecturer_id')
            ->whereIn('gl.ta_group_id', $groupIds)->where('gl.is_active', true)->whereIn('gl.role', self::SUPERVISOR_ROLES)
            ->orderBy('gl.role')->get(['gl.ta_group_id', 'gl.role', 'u.name'])
            ->groupBy('ta_group_id')
            ->map(fn ($rows) => $rows->map(fn ($r) => ['name' => (string) $r->name, 'role' => (string) $r->role])->values()->all())
            ->all();
    }

    public function hasPrimary(int $groupId): bool
    {
        return GroupLecturer::query()->where('ta_group_id', $groupId)->where('role', 'supervisor_1')->where('is_active', true)->exists();
    }

    private function assertLecturer(int $userId, int $studyProgramId, string $field): void
    {
        $user = User::query()->find($userId, ['id', 'account_type', 'study_program_id', 'is_active']);
        if ($user === null || $user->account_type !== AccountType::Lecturer || ! $user->is_active || $user->study_program_id !== $studyProgramId) {
            throw ValidationException::withMessages([
                $field => 'Pembimbing harus dosen aktif dari prodi kelompok ini.',
            ]);
        }
    }
}
