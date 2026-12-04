<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grouping\Livewire;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Modules\Modul1\Features\Grouping\Models\Group;
use App\Modules\Modul1\Features\Grouping\Services\GroupService;
use App\Modules\Modul1\Features\Grouping\Services\SupervisorService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

/**
 * Halaman /kelompok (FR-M03-02; Route API §7 halaman web). Koordinator melihat dan menghapus
 * kelompok prodinya; BAAF melihat semua prodi (baca saja).
 */
final class Groups extends Component
{
    public ?int $periodId = null;

    public string $search = '';

    public ?string $notice = null;

    /** @var list<string> */
    public array $problems = [];

    public function mount(PeriodReader $periods): void
    {
        Gate::authorize('viewAny', Group::class);
        $user = Auth::user();
        if (! $user->isBaaf() && $user->study_program_id !== null) {
            $this->periodId = $periods->activePeriod($user->study_program_id)?->id;
        }
    }

    public function delete(int $id, GroupService $groups): void
    {
        $this->notice = null;
        $this->problems = [];
        $group = Group::query()->findOrFail($id);
        Gate::authorize('delete', $group);

        try {
            $groups->delete($group);
            $this->notice = "Kelompok {$group->name} dihapus.";
        } catch (RuleViolationException $e) {
            $this->problems = [$e->getMessage(), ...array_map(fn ($r) => $r->message, $e->reasons)];
        }
    }

    /** Publikasi pembimbing (FR-M03-04 AC4). */
    public function publish(int $id, SupervisorService $supervisors): void
    {
        $this->notice = null;
        $this->problems = [];
        $group = Group::query()->findOrFail($id);
        Gate::authorize('publish', $group);

        try {
            $supervisors->publish($group);
            $this->notice = "Pembimbing kelompok {$group->name} dipublikasikan.";
        } catch (RuleViolationException $e) {
            $this->problems = [$e->getMessage(), ...array_map(fn ($r) => $r->message, $e->reasons)];
        }
    }

    public function render(PeriodReader $periods, GroupAccessGate $gate): View
    {
        $user = Auth::user();
        $search = trim($this->search);

        $rows = Group::query()
            ->when(! $user->isBaaf(), fn ($q) => $q->where('study_program_id', $user->study_program_id))
            ->when($this->periodId !== null, fn ($q) => $q->where('academic_period_id', $this->periodId))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'ilike', "%$search%")
                ->orWhere('official_code', 'ilike', "%$search%")->orWhere('current_title', 'ilike', "%$search%")))
            ->orderByDesc('academic_period_id')->orderBy('sequence_number')
            ->get(['id']);

        return view('modul1-grouping::livewire.groups', [
            'groups' => $rows->map(fn (Group $g) => $gate->summary($g->id)),
            'periods' => $user->isBaaf() || $user->study_program_id === null ? [] : $periods->forStudyProgram($user->study_program_id),
            'canCreate' => Gate::allows('create', Group::class),
        ]);
    }
}
