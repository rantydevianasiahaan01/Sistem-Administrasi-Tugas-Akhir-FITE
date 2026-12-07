<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grouping\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\Grouping\Models\GroupChangeRequest;
use App\Modules\Modul1\Features\Grouping\Models\GroupLecturer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pengajuan perubahan kelompok (FR-M03-09): anggota atau pembimbing mengajukan ganti pembimbing / perubahan anggota
 * beserta alasan; Koordinator TA memutuskan. Disetujui → perubahan diterapkan, riwayat penugasan lama tetap (nonaktif).
 *
 * proposal: supervisor_change {role: supervisor_1|supervisor_2, lecturer_id}; member_change {action: add|remove, student_id}.
 */
final class GroupChangeService
{
    public function __construct(
        private readonly GroupAccessGate $gate,
        private readonly NotificationService $notifications,
        private readonly SupervisionLoad $load,
    ) {}

    /** @param array<string, mixed> $proposal */
    public function request(int $groupId, int $userId, string $type, array $proposal, string $reason): GroupChangeRequest
    {
        abort_unless($this->gate->isMember($groupId, $userId) || $this->gate->isPrimarySupervisor($groupId, $userId)
            || $this->gate->isSecondarySupervisor($groupId, $userId), 403);
        $g = $this->gate->summary($groupId);
        if (! $g->supervisorsPublished) {
            throw RuleViolationException::because([new Reason('not_published', 'Sebelum pembimbing dipublikasikan, perubahan dilakukan Koordinator langsung di Pemetaan Kelompok.')]);
        }
        $errors = [];
        if (! array_key_exists($type, GroupChangeRequest::TYPES)) {
            $errors['type'] = 'Pilih jenis perubahan.';
        }
        if (trim($reason) === '') {
            $errors['reason'] = 'Alasan wajib diisi.';
        }
        $clean = $type === 'supervisor_change'
            ? ['role' => in_array($proposal['role'] ?? '', ['supervisor_1', 'supervisor_2'], true) ? $proposal['role'] : null, 'lecturer_id' => (int) ($proposal['lecturer_id'] ?? 0)]
            : ['action' => in_array($proposal['action'] ?? '', ['add', 'remove'], true) ? $proposal['action'] : null, 'student_id' => (int) ($proposal['student_id'] ?? 0)];
        if ($type === 'supervisor_change' && ($clean['role'] === null || $clean['lecturer_id'] === 0)) {
            $errors['proposal'] = 'Pilih posisi pembimbing dan dosen pengganti.';
        }
        if ($type === 'member_change' && ($clean['action'] === null || $clean['student_id'] === 0)) {
            $errors['proposal'] = 'Pilih jenis perubahan anggota dan mahasiswanya.';
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
        $this->validateProposal($g->id, $g->studyProgramId, $type, $clean);
        if (GroupChangeRequest::query()->where('ta_group_id', $groupId)->where('type', $type)->where('status', 'pending')->exists()) {
            throw RuleViolationException::because([new Reason('change_pending', 'Masih ada pengajuan sejenis yang menunggu keputusan Koordinator.')]);
        }
        $r = GroupChangeRequest::query()->create(['ta_group_id' => $groupId, 'requester_id' => $userId, 'type' => $type,
            'proposal' => $clean, 'reason' => trim($reason), 'status' => 'pending']);
        $this->notifications->notifyGroup($groupId, [GroupRole::Coordinator], new NotificationData(type: 'group_change_requested',
            title: GroupChangeRequest::TYPES[$type]." · {$g->name}", body: mb_substr(trim($reason), 0, 200), routeName: 'm1.perubahan.index',
            groupId: $groupId, dedupeKey: "group-change:{$r->id}"));

        return $r;
    }

    public function decide(User $coordinator, GroupChangeRequest $r, bool $approve, string $note): void
    {
        abort_unless($this->gate->isCoordinatorOf($r->ta_group_id, $coordinator->id), 403);
        if ($r->status !== 'pending') {
            throw RuleViolationException::because([new Reason('not_pending', 'Pengajuan ini sudah diputuskan.')]);
        }
        if (! $approve && trim($note) === '') {
            throw ValidationException::withMessages(['note' => 'Catatan wajib diisi saat menolak.']);
        }
        DB::transaction(function () use ($coordinator, $r, $approve, $note) {
            if ($approve) {
                $g = $this->gate->summary($r->ta_group_id);
                $this->validateProposal($g->id, $g->studyProgramId, $r->type, $r->proposal);
                $this->apply($r, $coordinator->id, trim($note));
            }
            $r->forceFill(['status' => $approve ? 'approved' : 'rejected', 'decided_by' => $coordinator->id, 'decided_at' => now(),
                'note' => trim($note) ?: null])->save();
        });
        $this->notifications->notifyGroup($r->ta_group_id, [GroupRole::Member, GroupRole::PrimarySupervisor, GroupRole::SecondarySupervisor],
            new NotificationData(type: 'group_change_decided', title: GroupChangeRequest::TYPES[$r->type].($approve ? ' disetujui' : ' ditolak'),
                body: trim($note) ?: ($approve ? 'Perubahan sudah diterapkan.' : ''), routeName: 'm1.groups.workspace',
                routeParams: ['group' => $r->ta_group_id], groupId: $r->ta_group_id, dedupeKey: "group-change-decided:{$r->id}"));
    }

    /** @return Collection<int, GroupChangeRequest> */
    public function forGroup(int $groupId): Collection
    {
        return GroupChangeRequest::query()->with('requester')->where('ta_group_id', $groupId)->latest('id')->get();
    }

    /** @return Collection<int, GroupChangeRequest> */
    public function forProgram(int $programId, string $status = 'pending'): Collection
    {
        return GroupChangeRequest::query()->with(['requester', 'group'])
            ->whereHas('group', fn ($q) => $q->where('study_program_id', $programId))
            ->when($status !== '', fn ($q) => $q->where('status', $status))->latest('id')->get();
    }

    /** Label isi usulan untuk tampilan. @param array<string, mixed> $p */
    public function describe(string $type, array $p): string
    {
        $name = fn (int $id) => (string) DB::table('users')->where('id', $id)->value('name');
        if ($type === 'supervisor_change') {
            return ($p['role'] === 'supervisor_1' ? 'Pembimbing Utama' : 'Pembimbing Pendamping').' diganti menjadi '.$name((int) $p['lecturer_id']);
        }

        return ($p['action'] === 'add' ? 'Tambah anggota: ' : 'Keluarkan anggota: ').$name((int) $p['student_id']);
    }

    /** @param array<string, mixed> $p */
    private function validateProposal(int $groupId, int $programId, string $type, array $p): void
    {
        $fail = fn (string $m) => throw ValidationException::withMessages(['proposal' => $m]);
        if ($type === 'supervisor_change') {
            $l = User::query()->find($p['lecturer_id']);
            if ($l === null || $l->account_type !== AccountType::Lecturer || ! $l->is_active || $l->study_program_id !== $programId) {
                $fail('Dosen pengganti harus dosen aktif prodi ini.');
            }
            if (! $l->can_supervise) {
                $fail('Dosen pengganti terdaftar sebagai Dosen Penguji saja, bukan pembimbing.');
            }
            $other = GroupLecturer::query()->where('ta_group_id', $groupId)->where('is_active', true)
                ->whereIn('role', ['supervisor_1', 'supervisor_2'])->where('role', '!=', $p['role'])->value('lecturer_id');
            $current = GroupLecturer::query()->where('ta_group_id', $groupId)->where('is_active', true)->where('role', $p['role'])->value('lecturer_id');
            if ((int) $other === (int) $p['lecturer_id'] || (int) $current === (int) $p['lecturer_id']) {
                $fail('Dosen pengganti sudah menjadi pembimbing kelompok ini.');
            }

            return;
        }
        $active = DB::table('group_members')->where('ta_group_id', $groupId)->where('is_active', true);
        if ($p['action'] === 'remove') {
            if (! (clone $active)->where('student_id', $p['student_id'])->exists()) {
                $fail('Mahasiswa bukan anggota aktif kelompok ini.');
            }
            if ((clone $active)->count() <= 1) {
                $fail('Kelompok harus tetap punya minimal satu anggota.');
            }

            return;
        }
        $period = (int) DB::table('ta_groups')->where('id', $groupId)->value('academic_period_id');
        $reg = DB::table('ta_registrations')->where('student_id', $p['student_id'])->where('academic_period_id', $period)->where('status', 'eligible')->value('id');
        if ($reg === null) {
            $fail('Mahasiswa belum dinyatakan layak pada periode ini.');
        }
        $inGroup = DB::table('group_members as m')->join('ta_groups as g', 'g.id', '=', 'm.ta_group_id')
            ->where('m.student_id', $p['student_id'])->where('m.is_active', true)->where('g.academic_period_id', $period)->exists();
        if ($inGroup) {
            $fail('Mahasiswa sudah tergabung di kelompok lain.');
        }
    }

    /** @param string $note dipakai juga sebagai alasan melebihi kuota */
    private function apply(GroupChangeRequest $r, int $actorId, string $note): void
    {
        $p = $r->proposal;
        $now = now();
        if ($r->type === 'supervisor_change') {
            if ($note === '' && $this->load->exceeds((int) $p['lecturer_id'], $r->ta_group_id)) {
                throw RuleViolationException::because([new Reason('quota_exceeded', 'Dosen pengganti sudah mencapai kuota. Isi catatan sebagai alasan melebihi kuota.')]);
            }
            GroupLecturer::query()->where('ta_group_id', $r->ta_group_id)->where('role', $p['role'])->where('is_active', true)
                ->update(['is_active' => false, 'revoked_at' => $now, 'updated_at' => $now]);
            GroupLecturer::query()->create(['ta_group_id' => $r->ta_group_id, 'lecturer_id' => (int) $p['lecturer_id'], 'role' => $p['role'],
                'assigned_by' => $actorId, 'assigned_at' => $now, 'is_active' => true, 'quota_override_reason' => $note ?: null]);

            return;
        }
        if ($p['action'] === 'remove') {
            DB::table('group_members')->where('ta_group_id', $r->ta_group_id)->where('student_id', $p['student_id'])->where('is_active', true)
                ->update(['is_active' => false, 'left_at' => $now]);

            return;
        }
        $period = (int) DB::table('ta_groups')->where('id', $r->ta_group_id)->value('academic_period_id');
        DB::table('group_members')->insert(['ta_group_id' => $r->ta_group_id, 'student_id' => (int) $p['student_id'], 'is_active' => true, 'joined_at' => $now,
            'ta_registration_id' => DB::table('ta_registrations')->where('student_id', $p['student_id'])->where('academic_period_id', $period)->where('status', 'eligible')->value('id')]);
    }
}
