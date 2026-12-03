<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Titles\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Models\User;
use App\Modules\Modul1\Contracts\Grouping\GroupReader;
use App\Modules\Modul1\Contracts\Grouping\GroupTitleWriter;
use App\Modules\Modul1\Contracts\Grouping\SupervisorAssignmentService;
use App\Modules\Modul1\Features\Titles\Data\ProposalStatus;
use App\Modules\Modul1\Features\Titles\Models\TitleProposal;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Alur usulan judul dan validasi pembimbing (FR-M03-03, FR-M03-04; Route API v3 §7.2–7.3).
 * Hak akses dicek TitleProposalPolicy di pemanggil. Data kelompok hanya lewat kontrak
 * (GroupAccessGate, GroupReader, SupervisorAssignmentService, GroupTitleWriter; R2).
 *
 * - Ajukan: satu usulan aktif per kelompok → 409 (partial unique index sebagai lapis terakhir).
 * - Klaim dosen: SELECT ... FOR UPDATE; sudah diambil → 409 (AC3).
 * - Tolak dosen: alasan wajib; usulan menjadi rejected, kelompok bisa mengajukan lagi (AC4).
 * - Setujui Koordinator: dosen pengambil menjadi Pembimbing 1 (belum publik) + judul kelompok,
 *   dalam satu transaksi (M03-04 AC1, AC3).
 * - Tolak Koordinator: catatan wajib; usulan kembali ke pending_lecturer (AC2).
 */
final class TitleProposalService
{
    public function __construct(
        private readonly GroupAccessGate $groups,
        private readonly GroupReader $groupReader,
        private readonly SupervisorAssignmentService $supervisors,
        private readonly GroupTitleWriter $titles,
        private readonly NotificationService $notifications,
    ) {}

    /** @return Collection<int, TitleProposal> usulan aktif dulu, lalu riwayat terbaru */
    public function forGroup(int $groupId): Collection
    {
        return TitleProposal::query()->where('ta_group_id', $groupId)
            ->with(['submitter:id,name,username', 'selector:id,name', 'validator:id,name'])
            ->orderByRaw("CASE WHEN status IN ('pending_lecturer','selected','approved') THEN 0 ELSE 1 END")
            ->orderByDesc('submitted_at')->orderByDesc('id')
            ->get();
    }

    public function activeFor(int $groupId): ?TitleProposal
    {
        return TitleProposal::query()->where('ta_group_id', $groupId)->whereIn('status', ProposalStatus::activeValues())->first();
    }

    /** @return Collection<int, TitleProposal> */
    public function inProgram(int $studyProgramId, ProposalStatus $status): Collection
    {
        return TitleProposal::query()
            ->whereIn('ta_group_id', $this->groupReader->groupIdsInProgram($studyProgramId))
            ->where('status', $status->value)
            ->with(['selector:id,name'])
            ->orderBy('submitted_at')->orderBy('id')
            ->get();
    }

    /** @return Collection<int, TitleProposal> usulan yang diambil dosen ini (menunggu validasi/disetujui) */
    public function claimedBy(int $lecturerId): Collection
    {
        return TitleProposal::query()->where('selected_by', $lecturerId)
            ->whereIn('status', [ProposalStatus::Selected->value, ProposalStatus::Approved->value])
            ->orderByDesc('selected_at')->get();
    }

    /** @param array{title: string, description: string, field: string} $data */
    public function submit(GroupSummary $group, User $actor, array $data): TitleProposal
    {
        if ($this->activeFor($group->id) !== null) {
            throw new RuleViolationException('Kelompok ini sudah punya usulan judul yang aktif.', [
                new Reason('active_proposal_exists', 'Tunggu keputusan dosen atau Koordinator atas usulan yang ada.'),
            ]);
        }

        return TitleProposal::query()->create([
            'ta_group_id' => $group->id,
            'title' => trim($data['title']),
            'description' => trim($data['description']),
            'field' => trim($data['field']),
            'status' => ProposalStatus::PendingLecturer->value,
            'submitted_by' => $actor->id,
            'submitted_at' => now(),
        ])->refresh();
    }

    public function claim(TitleProposal $proposal, User $lecturer): TitleProposal
    {
        $proposal = DB::transaction(function () use ($proposal, $lecturer) {
            $locked = TitleProposal::query()->lockForUpdate()->findOrFail($proposal->id);
            if ($locked->status !== ProposalStatus::PendingLecturer) {
                throw new RuleViolationException('Usulan judul ini sudah diambil atau tidak lagi menunggu dosen.', [
                    new Reason('proposal_taken', 'Pilih usulan lain yang masih menunggu dosen.'),
                ]);
            }
            $locked->forceFill([
                'status' => ProposalStatus::Selected->value, 'selected_by' => $lecturer->id, 'selected_at' => now(),
            ])->save();

            return $locked;
        });

        $this->notifyMembers($proposal, 'title_selected', 'Usulan judul diambil dosen',
            "Usulan \"{$proposal->title}\" diambil {$lecturer->name} dan menunggu validasi Koordinator.");

        return $proposal->refresh();
    }

    public function decline(TitleProposal $proposal, User $lecturer, string $reason): TitleProposal
    {
        $proposal = DB::transaction(function () use ($proposal, $reason) {
            $locked = TitleProposal::query()->lockForUpdate()->findOrFail($proposal->id);
            $this->assertStatus($locked, ProposalStatus::PendingLecturer, 'proposal_not_pending', 'Usulan judul ini tidak lagi menunggu dosen.');
            $locked->forceFill(['status' => ProposalStatus::Rejected->value, 'rejection_reason' => trim($reason)])->save();

            return $locked;
        });

        $this->notifyMembers($proposal, 'title_rejected', 'Usulan judul ditolak',
            "Usulan \"{$proposal->title}\" ditolak dosen. Alasan: {$proposal->rejection_reason}. Silakan ajukan usulan baru.");

        return $proposal->refresh();
    }

    public function approveSupervisor(TitleProposal $proposal, User $coordinator, ?int $secondaryId = null, ?string $quotaReason = null): TitleProposal
    {
        $proposal = DB::transaction(function () use ($proposal, $coordinator, $secondaryId, $quotaReason) {
            $locked = TitleProposal::query()->lockForUpdate()->findOrFail($proposal->id);
            $this->assertStatus($locked, ProposalStatus::Selected, 'proposal_not_selected', 'Usulan judul ini belum diambil dosen atau sudah divalidasi.');

            $this->supervisors->assign($locked->ta_group_id, (int) $locked->selected_by, $secondaryId, $coordinator->id, $locked->id, $quotaReason);
            $this->titles->setTitle($locked->ta_group_id, $locked->title);

            $locked->forceFill([
                'status' => ProposalStatus::Approved->value, 'validated_by' => $coordinator->id,
                'validated_at' => now(), 'validation_note' => null,
            ])->save();

            return $locked;
        });

        $this->notifyMembers($proposal, 'title_approved', 'Usulan judul disetujui',
            "Judul \"{$proposal->title}\" disetujui. Pembimbing akan aktif setelah dipublikasikan Koordinator.");

        return $proposal->refresh();
    }

    public function rejectSupervisor(TitleProposal $proposal, User $coordinator, string $note): TitleProposal
    {
        $proposal = DB::transaction(function () use ($proposal, $coordinator, $note) {
            $locked = TitleProposal::query()->lockForUpdate()->findOrFail($proposal->id);
            $this->assertStatus($locked, ProposalStatus::Selected, 'proposal_not_selected', 'Usulan judul ini tidak sedang menunggu validasi Koordinator.');
            $locked->forceFill([
                'status' => ProposalStatus::PendingLecturer->value, 'selected_by' => null, 'selected_at' => null,
                'validated_by' => $coordinator->id, 'validated_at' => now(), 'validation_note' => trim($note),
            ])->save();

            return $locked;
        });

        $this->notifyMembers($proposal, 'title_supervisor_rejected', 'Pilihan dosen tidak disetujui',
            "Koordinator tidak menyetujui dosen pengambil usulan \"{$proposal->title}\". Usulan kembali menunggu dosen.");

        return $proposal->refresh();
    }

    public function studyProgramOf(TitleProposal $proposal): int
    {
        return $this->groups->summary($proposal->ta_group_id)->studyProgramId;
    }

    private function assertStatus(TitleProposal $p, ProposalStatus $expected, string $code, string $message): void
    {
        if ($p->status !== $expected) {
            throw new RuleViolationException($message, [new Reason($code, "Status saat ini: {$p->status->label()}.")]);
        }
    }

    private function notifyMembers(TitleProposal $p, string $type, string $title, string $body): void
    {
        $this->notifications->notifyGroup($p->ta_group_id, [GroupRole::Member], new NotificationData(
            type: $type, title: $title, body: $body,
            routeName: 'm1.groups.title', routeParams: ['group' => $p->ta_group_id], groupId: $p->ta_group_id,
            dedupeKey: "$type:{$p->id}:".now()->timestamp,
        ));
    }
}
