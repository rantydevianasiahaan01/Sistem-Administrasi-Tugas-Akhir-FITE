<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grouping\Services;

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Examiners\ExaminerAssignmentService;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\Grouping\Models\ExaminerDraft;
use App\Modules\Modul1\Features\Grouping\Models\Group;
use App\Modules\Modul1\Features\Grouping\Models\GroupLecturer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Halaman Penetapan Penguji Koordinator (revisi 9 Des 2026, prototipe HTML v6 #/koor/penguji).
 *
 * Status per kelompok berpembimbing terpublikasi:
 *  - belum   : belum ada penguji aktif maupun draf;
 *  - draf    : pilihan Penguji 1 & 2 disimpan, belum terlihat oleh dosen/mahasiswa;
 *  - terbit  : penguji aktif (ExaminerAssignmentService::assign; dosen diberi tahu).
 * Kelompok yang pembimbingnya belum dipublikasikan masuk "Belum dapat ditetapkan".
 */
final class ExaminerPlanningService
{
    public function __construct(private readonly ExaminerAssignmentService $assignments) {}

    /**
     * @return array{rows: list<array<string, mixed>>, blocked: list<array{id:int, name:string, title:?string}>}
     */
    public function overview(int $programId, int $periodId): array
    {
        $groups = Group::query()->where('study_program_id', $programId)->where('academic_period_id', $periodId)
            ->orderBy('sequence_number')->orderBy('id')->get(['id', 'name', 'current_title', 'is_published']);
        $ids = $groups->pluck('id')->all();
        $lecturers = GroupLecturer::query()->whereIn('ta_group_id', $ids)->where('is_active', true)
            ->whereIn('role', ['supervisor_1', 'supervisor_2', 'examiner_1', 'examiner_2'])->get()->groupBy('ta_group_id');
        $drafts = ExaminerDraft::query()->whereIn('ta_group_id', $ids)->get()->keyBy('ta_group_id');
        $names = User::query()->whereIn('id', $lecturers->flatten()->pluck('lecturer_id')
            ->merge($drafts->pluck('examiner_1_id'))->merge($drafts->pluck('examiner_2_id'))->unique()->all())->pluck('name', 'id');

        $rows = [];
        $blocked = [];
        foreach ($groups as $g) {
            if (! $g->is_published) {
                $blocked[] = ['id' => $g->id, 'name' => $g->name, 'title' => $g->current_title];

                continue;
            }
            $byRole = ($lecturers[$g->id] ?? collect())->keyBy('role');
            $draft = $drafts[$g->id] ?? null;
            $aktif = isset($byRole['examiner_1'], $byRole['examiner_2']);
            $rows[] = [
                'id' => $g->id,
                'name' => $g->name,
                'title' => $g->current_title,
                'supervisors' => array_values(array_filter([
                    isset($byRole['supervisor_1']) ? $names[$byRole['supervisor_1']->lecturer_id] ?? null : null,
                    isset($byRole['supervisor_2']) ? $names[$byRole['supervisor_2']->lecturer_id] ?? null : null,
                ])),
                'supervisor_ids' => array_values(array_filter([$byRole['supervisor_1']->lecturer_id ?? null, $byRole['supervisor_2']->lecturer_id ?? null])),
                'status' => $draft !== null ? 'draf' : ($aktif ? 'terbit' : 'belum'),
                'published' => $aktif ? [$names[$byRole['examiner_1']->lecturer_id] ?? '—', $names[$byRole['examiner_2']->lecturer_id] ?? '—'] : null,
                'published_ids' => $aktif ? [$byRole['examiner_1']->lecturer_id, $byRole['examiner_2']->lecturer_id] : null,
                'draft' => $draft ? [$names[$draft->examiner_1_id] ?? '—', $names[$draft->examiner_2_id] ?? '—'] : null,
                'draft_ids' => $draft ? [$draft->examiner_1_id, $draft->examiner_2_id] : null,
            ];
        }

        return ['rows' => $rows, 'blocked' => $blocked];
    }

    /** Dosen aktif prodi yang dapat dipilih sebagai penguji. @return array<int, string> id => nama */
    public function candidates(int $programId): array
    {
        return User::query()->where('account_type', AccountType::Lecturer)->where('is_active', true)
            ->where('study_program_id', $programId)->orderBy('name')->get(['id', 'name'])
            ->mapWithKeys(fn (User $u) => [$u->id => $u->name])->all();
    }

    /** Label pilihan dosen: nama + NIP/username agar dosen bernama sama dapat dibedakan. @return array<int, string> */
    public function candidateLabels(int $programId): array
    {
        return User::query()->where('account_type', AccountType::Lecturer)->where('is_active', true)
            ->where('study_program_id', $programId)->orderBy('name')->get(['id', 'name', 'username'])
            ->mapWithKeys(fn (User $u) => [$u->id => "{$u->name} ({$u->username})"])->all();
    }

    /** Simpan pilihan sebagai draf (belum terlihat dosen/mahasiswa). */
    public function saveDraft(int $groupId, int $examiner1Id, int $examiner2Id, User $actor): void
    {
        $group = $this->checkedGroup($groupId, $actor);
        $this->checkChoice($group, $examiner1Id, $examiner2Id);

        ExaminerDraft::query()->updateOrCreate(['ta_group_id' => $group->id], [
            'examiner_1_id' => $examiner1Id, 'examiner_2_id' => $examiner2Id, 'saved_by' => $actor->id,
        ]);
    }

    /** Publikasikan pilihan (langsung atau dari draf): peran aktif + notifikasi dosen (ExaminerAssignmentService). */
    public function publish(int $groupId, ?int $examiner1Id, ?int $examiner2Id, User $actor): void
    {
        $group = $this->checkedGroup($groupId, $actor);
        if ($examiner1Id === null || $examiner2Id === null) {
            $draft = ExaminerDraft::query()->where('ta_group_id', $group->id)->first()
                ?? throw ValidationException::withMessages(['examiner_1_id' => 'Pilih Penguji 1 dan Penguji 2 lebih dulu.']);
            [$examiner1Id, $examiner2Id] = [$draft->examiner_1_id, $draft->examiner_2_id];
        }
        $this->checkChoice($group, $examiner1Id, $examiner2Id);

        DB::transaction(function () use ($group, $examiner1Id, $examiner2Id, $actor) {
            $this->assignments->assign($group->id, $examiner1Id, $examiner2Id, $actor->id);
            ExaminerDraft::query()->where('ta_group_id', $group->id)->delete();
        });
    }

    /** Batalkan: hapus draf dan cabut penguji aktif kelompok. */
    public function cancel(int $groupId, User $actor): void
    {
        $group = $this->checkedGroup($groupId, $actor);
        DB::transaction(function () use ($group) {
            ExaminerDraft::query()->where('ta_group_id', $group->id)->delete();
            GroupLecturer::query()->where('ta_group_id', $group->id)->where('is_active', true)
                ->whereIn('role', ['examiner_1', 'examiner_2'])
                ->update(['is_active' => false, 'revoked_at' => now(), 'updated_at' => now()]);
        });
    }

    private function checkedGroup(int $groupId, User $actor): Group
    {
        $group = Group::query()->findOrFail($groupId);
        if (! $actor->isCoordinatorOf($group->study_program_id)) {
            throw NotAuthorizedException::for('menetapkan penguji kelompok ini (hanya Koordinator TA prodi kelompok)');
        }
        if (! $group->is_published) {
            throw ValidationException::withMessages(['examiner_1_id' => 'Publikasikan pembimbing kelompok lebih dulu.']);
        }

        return $group;
    }

    private function checkChoice(Group $group, int $examiner1Id, int $examiner2Id): void
    {
        if ($examiner1Id === $examiner2Id) {
            throw ValidationException::withMessages(['examiner_2_id' => 'Penguji 1 dan Penguji 2 harus berbeda.']);
        }
        $candidates = $this->candidates($group->study_program_id);
        foreach (['examiner_1_id' => $examiner1Id, 'examiner_2_id' => $examiner2Id] as $field => $id) {
            if (! isset($candidates[$id])) {
                throw ValidationException::withMessages([$field => 'Penguji harus dosen aktif di prodi kelompok.']);
            }
        }
        $supervisors = GroupLecturer::query()->where('ta_group_id', $group->id)->where('is_active', true)
            ->whereIn('role', ['supervisor_1', 'supervisor_2'])->pluck('lecturer_id')->all();
        foreach (['examiner_1_id' => $examiner1Id, 'examiner_2_id' => $examiner2Id] as $field => $id) {
            if (in_array($id, $supervisors, true)) {
                throw ValidationException::withMessages([$field => $candidates[$id].' adalah pembimbing kelompok ini; penguji tidak boleh pembimbing (BR-33).']);
            }
        }
    }
}
