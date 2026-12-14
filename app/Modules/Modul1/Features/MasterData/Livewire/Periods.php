<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\MasterData\Livewire;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Modules\Modul1\Features\MasterData\Http\Requests\PeriodRequest;
use App\Modules\Modul1\Features\MasterData\Models\AcademicPeriod;
use App\Modules\Modul1\Features\MasterData\Models\StudyProgram;
use App\Modules\Modul1\Features\MasterData\Services\AcademicPeriodService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

/**
 * Halaman /master/periode (Route API §4.6, FR-M00-04).
 * Koordinator mengelola periode prodinya; BAAF melihat semua prodi (baca saja, AC4).
 * Aturan bisnis sama dengan API (AcademicPeriodService); hak akses dicek ulang tiap aksi.
 */
final class Periods extends Component
{
    public ?int $editingId = null;

    public bool $showForm = false;

    public string $name = '';

    public string $semester = 'odd';

    public string $start_date = '';

    public string $end_date = '';

    public ?int $filterProgram = null;

    public ?string $notice = null;

    /** @var list<string> */
    public array $problems = [];

    public function mount(): void
    {
        Gate::authorize('viewAny', AcademicPeriod::class);
    }

    public function create(): void
    {
        $this->authorizeCreate();
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $period = $this->findForUpdate($id);
        $this->editingId = $period->id;
        $this->name = $period->name;
        $this->semester = $period->semester;
        $this->start_date = $period->start_date->toDateString();
        $this->end_date = $period->end_date->toDateString();
        $this->showForm = true;
        $this->resetFeedback();
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    public function save(AcademicPeriodService $periods): void
    {
        $this->resetFeedback();
        $data = $this->validate(
            array_diff_key(PeriodRequest::rulesFor(false), ['study_program_id' => true]),
            PeriodRequest::messagesFor(),
            PeriodRequest::attributesFor(),
        );

        $this->attempt(function () use ($periods, $data) {
            if ($this->editingId === null) {
                $this->authorizeCreate();
                $periods->create($data + ['study_program_id' => (int) auth()->user()->study_program_id]);
                $this->notice = "Periode {$data['name']} dibuat sebagai draf.";
            } else {
                $periods->update($this->findForUpdate($this->editingId), $data);
                $this->notice = "Periode {$data['name']} diperbarui.";
            }
            $this->resetForm();
        });
    }

    public function activate(int $id, AcademicPeriodService $periods): void
    {
        $this->resetFeedback();
        $this->attempt(function () use ($id, $periods) {
            $period = $periods->activate($this->findForUpdate($id));
            $this->notice = "Periode {$period->name} kini aktif.";
        });
    }

    public function deactivate(int $id, AcademicPeriodService $periods): void
    {
        $this->resetFeedback();
        $this->attempt(function () use ($id, $periods) {
            $period = $periods->deactivate($this->findForUpdate($id));
            $this->notice = "Periode {$period->name} dinonaktifkan.";
        });
    }

    public function delete(int $id, AcademicPeriodService $periods): void
    {
        $this->resetFeedback();
        $this->attempt(function () use ($id, $periods) {
            $period = $this->findForUpdate($id);
            $periods->delete($period);
            $this->notice = "Periode {$period->name} dihapus.";
        });
    }

    public function render(): View
    {
        $user = auth()->user();

        $periods = AcademicPeriod::query()->with('studyProgram')
            ->when(! $user->isBaaf(), fn ($q) => $q->where('study_program_id', $user->study_program_id))
            ->when($user->isBaaf() && $this->filterProgram, fn ($q) => $q->where('study_program_id', $this->filterProgram))
            ->orderByDesc('start_date')->orderBy('id')
            ->get();

        return view('modul1-master-data::livewire.periods', [
            'periods' => $periods,
            'canManage' => Gate::allows('create', [AcademicPeriod::class, (int) $user->study_program_id]),
            'isBaaf' => $user->isBaaf(),
            'programs' => $user->isBaaf() ? StudyProgram::query()->orderBy('code')->get() : collect(),
        ]);
    }

    private function attempt(callable $action): void
    {
        try {
            $action();
        } catch (RuleViolationException $e) {
            $this->problems = array_values(array_unique([
                $e->getMessage(),
                ...array_map(fn ($r) => $r->message, $e->reasons),
            ]));
        }
    }

    private function authorizeCreate(): void
    {
        Gate::authorize('create', [AcademicPeriod::class, (int) auth()->user()->study_program_id]);
    }

    private function findForUpdate(int $id): AcademicPeriod
    {
        $period = AcademicPeriod::query()->findOrFail($id);
        Gate::authorize('update', $period);

        return $period;
    }

    private function resetForm(): void
    {
        $this->reset(['editingId', 'showForm', 'name', 'start_date', 'end_date']);
        $this->semester = 'odd';
        $this->resetValidation();
    }

    private function resetFeedback(): void
    {
        $this->notice = null;
        $this->problems = [];
    }
}
