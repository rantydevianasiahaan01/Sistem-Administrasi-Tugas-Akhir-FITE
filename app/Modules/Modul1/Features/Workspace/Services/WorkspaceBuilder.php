<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Workspace\Services;

use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Configuration\ConfigurationReader;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupLecturer;
use App\Contracts\Modul1\Groups\GroupMember;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Contracts\Modul2\Assessment\AssessmentStatusProvider;
use App\Contracts\Modul2\Assessment\StageAssessmentStatus;
use App\Models\User;
use App\Modules\Modul1\Contracts\Titles\TitleProposalReader;
use App\Modules\Modul1\Features\Workspace\Data\RoomStage;
use App\Modules\Modul1\Features\Workspace\Data\WorkspaceFeatures;
use Illuminate\Routing\Router;

/**
 * Ringkasan ruang kelompok (FR-M03-11 AC1–AC2, AC4–AC5; Route API §7.1).
 * Fitur komposisi (L5): hanya membaca kontrak (GroupAccessGate, TitleProposalReader,
 * ConfigurationReader, AssessmentStatusProvider), tidak punya tabel.
 *
 * - Tahap ruang (a–b–c) dari GroupSummary::roomStage.
 * - Setiap fitur: terbuka/terkunci + alasan (tahap belum tercapai, fitur belum tersedia).
 * - Penguji tanpa peran lain hanya melihat judul, dokumen, jadwal sidang (AC5).
 */
final class WorkspaceBuilder
{
    public function __construct(
        private readonly GroupAccessGate $gate,
        private readonly TitleProposalReader $titles,
        private readonly ConfigurationReader $configuration,
        private readonly AssessmentStatusProvider $assessments,
        private readonly Router $router,
    ) {}

    /** @return list<GroupRole> peran pengguna di kelompok; kosong = tidak berhak membuka ruang */
    public function rolesOf(GroupSummary $group, User $user): array
    {
        return array_values(array_filter(
            $this->gate->rolesIn($group->id, $user->id),
            fn (GroupRole $r) => $r !== GroupRole::Baaf, // BAAF tidak termasuk aktor ruang kelompok (Route API §7.1)
        ));
    }

    public function isExaminerOnly(array $roleValues): bool
    {
        return $roleValues !== [] && array_diff($roleValues, ['examiner_1', 'examiner_2']) === [];
    }

    /** @return array<string, mixed> */
    public function build(GroupSummary $group, User $user): array
    {
        $roles = WorkspaceFeatures::roleValues($this->rolesOf($group, $user));
        $examinerOnly = $this->isExaminerOnly($roles);
        $stage = RoomStage::tryFrom($group->roomStage) ?? RoomStage::A;
        $canSeeProposal = array_intersect($roles, ['member', 'coordinator']) !== [];

        return [
            'group' => [
                'id' => $group->id,
                'name' => $group->name,
                'official_code' => $group->officialCode,
                'current_title' => $group->currentTitle,
                'study_program_id' => $group->studyProgramId,
                'period_id' => $group->periodId,
                'supervisors_published' => $group->supervisorsPublished,
            ],
            'viewer' => ['roles' => $roles, 'limited' => $examinerOnly],
            'room_stage' => [
                'code' => $stage->value,
                'label' => $stage->label(),
                'description' => $stage->description(),
                'steps' => array_map(fn (RoomStage $s) => [
                    'code' => $s->value, 'label' => $s->label(), 'reached' => $stage->reached($s), 'current' => $s === $stage,
                ], RoomStage::cases()),
            ],
            'members' => array_map(fn (GroupMember $m) => [
                'student_id' => $m->studentId, 'name' => $m->name, 'username' => $m->username,
            ], $group->members),
            'lecturers' => array_map(fn (GroupLecturer $l) => [
                'lecturer_id' => $l->lecturerId, 'name' => $l->name, 'role' => $l->role->value, 'role_label' => $this->roleLabel($l->role),
            ], $group->lecturers),
            'title_proposal' => $canSeeProposal ? $this->proposal($group->id) : null,
            'assessments' => $this->assessmentProgress($group->id),
            'features' => $this->features($group, $stage, $roles, $examinerOnly),
        ];
    }

    /** @return array<string, mixed>|null usulan aktif, atau usulan terakhir yang ditolak */
    private function proposal(int $groupId): ?array
    {
        $p = $this->titles->activeForGroup($groupId) ?? $this->titles->latestForGroup($groupId);
        if ($p === null) {
            return null;
        }

        return [
            'id' => $p->id,
            'title' => $p->title,
            'status' => $p->status,
            'status_label' => $p->statusLabel,
            'selected_by' => $p->selectedByName,
            'note' => $p->note,
            'submitted_at' => $p->submittedAt->format(DATE_ATOM),
        ];
    }

    /**
     * Kemajuan tahap penilaian dari Modul 2 (AssessmentStatusProvider). Sampai Kelompok 5
     * mendaftarkannya, NullAssessmentStatusProvider mengembalikan daftar kosong = semua tahap
     * belum dimulai (Spesifikasi Kontrak §3.13).
     *
     * @return list<array<string, mixed>>
     */
    private function assessmentProgress(int $groupId): array
    {
        try {
            $stages = $this->configuration->snapshotForGroup($groupId)->stages;
        } catch (ResourceNotFoundException) {
            return [];
        }

        $statuses = [];
        foreach ($this->assessments->forGroup($groupId) as $s) {
            /** @var StageAssessmentStatus $s */
            $statuses[$s->stageId] = $s;
        }

        $result = [];
        foreach ($stages as $stage) {
            if (! $stage->isActive) {
                continue;
            }
            $s = $statuses[$stage->id] ?? null;
            $result[] = [
                'stage_id' => $stage->id,
                'name' => $stage->name,
                'order' => $stage->order,
                'phase' => $s?->phase->value ?? 'not_started',
                'scheduled_at' => $s?->scheduledAt?->format(DATE_ATOM),
                'result_label' => $s?->resultLabel,
            ];
        }
        usort($result, fn ($a, $b) => $a['order'] <=> $b['order']);

        return $result;
    }

    /**
     * @param  list<string>  $roles
     * @return list<array<string, mixed>>
     */
    private function features(GroupSummary $group, RoomStage $stage, array $roles, bool $examinerOnly): array
    {
        $result = [];
        foreach (WorkspaceFeatures::FEATURES as $key => $f) {
            if ($examinerOnly && ! in_array($key, WorkspaceFeatures::EXAMINER_ONLY, true)) {
                continue; // AC5: penguji terbatas
            }
            if (array_intersect($roles, $f['roles']) === []) {
                continue;
            }

            $reason = null;
            if (! $stage->reached($f['stage'])) {
                $reason = $stage->lockedReason();
            } elseif ($f['route'] !== null && ! $this->router->has($f['route'])) {
                $reason = ['code' => 'feature_unavailable', 'message' => 'Fitur ini sedang dikembangkan.'];
            }

            $linkable = $reason === null && $f['route'] !== null
                && ($key !== 'title' || array_intersect($roles, ['member', 'coordinator']) !== []);

            $result[] = [
                'key' => $key,
                'label' => $f['label'],
                'open' => $reason === null,
                'url' => $linkable ? route($f['route'], ['group' => $group->id]) : null,
                'opens_at_stage' => $f['stage']->value,
                'locked_reason' => $reason,
            ];
        }

        return $result;
    }

    private function roleLabel(GroupRole $role): string
    {
        return match ($role) {
            GroupRole::PrimarySupervisor => 'Pembimbing 1',
            GroupRole::SecondarySupervisor => 'Pembimbing 2',
            GroupRole::Examiner1 => 'Penguji 1',
            GroupRole::Examiner2 => 'Penguji 2',
            default => $role->value,
        };
    }
}
