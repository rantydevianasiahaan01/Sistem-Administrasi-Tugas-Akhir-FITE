<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grading\Livewire;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Models\User;
use App\Modules\Modul1\Features\Grading\Models\AssessmentComponent;
use App\Modules\Modul1\Features\Grading\Models\GradeScale;
use App\Modules\Modul1\Features\Grading\Models\ResultClassification;
use App\Modules\Modul1\Features\Grading\Services\GradingService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Pengaturan › Komponen & Skala Nilai (FR-M01-06, FR-M01-07). Koordinator prodi mengubah; BAAF melihat. */
final class GradingSettings extends Component
{
    public int $programId;

    public int $periodId;

    #[Url]
    public string $tab = 'komponen';

    #[Url]
    public string $fase = 'ta_1';

    public string $notice = '';

    // Form komponen
    public ?int $compId = null;

    public ?int $compParent = null;

    public string $compName = '';

    public string $compWeight = '';

    public string $compRole = 'supervisor';

    /** @var list<array{assessor_role:string, share:string}> */
    public array $compShares = [];

    /** @var list<array{label:string, description:string, max_score:string}> */
    public array $compRubric = [];

    /** @var list<array<string,mixed>> */
    public array $scales = [];

    /** @var list<array{id:?int, name:string, description:string}> */
    public array $classes = [];

    public function mount(int $programId, int $periodId): void
    {
        $this->programId = $programId;
        $this->periodId = $periodId;
        abort_unless($this->canView(), 403);
        $this->loadScales();
        $this->loadClasses();
    }

    public function bukaKomponen(?int $id = null, ?int $parent = null): void
    {
        $this->resetValidation();
        $c = $id ? AssessmentComponent::query()->with('shares')->where('study_program_id', $this->programId)->findOrFail($id) : null;
        $this->compId = $c?->id;
        $this->compParent = $c?->parent_id ?? $parent;
        $this->compName = $c?->name ?? '';
        $this->compWeight = $c ? rtrim(rtrim((string) $c->weight, '0'), '.') : '';
        $this->compRole = $c?->responsible_role ?? 'supervisor';
        $this->compShares = $c ? $c->shares->map(fn ($s) => ['assessor_role' => $s->assessor_role, 'share' => rtrim(rtrim((string) $s->share, '0'), '.')])->values()->all()
            : [['assessor_role' => 'supervisor', 'share' => '100']];
        $this->compRubric = $c ? collect($c->rubric ?? [])->map(fn ($r) => ['label' => $r['label'], 'description' => (string) ($r['description'] ?? ''), 'max_score' => (string) $r['max_score']])->values()->all() : [];
        $this->dispatch('buka-modal', 'komponen');
    }

    public function tambahPorsi(): void
    {
        $this->compShares[] = ['assessor_role' => 'examiner_1', 'share' => ''];
    }

    public function hapusPorsi(int $i): void
    {
        unset($this->compShares[$i]);
        $this->compShares = array_values($this->compShares);
    }

    public function tambahKriteria(): void
    {
        $this->compRubric[] = ['label' => '', 'description' => '', 'max_score' => ''];
    }

    public function hapusKriteria(int $i): void
    {
        unset($this->compRubric[$i]);
        $this->compRubric = array_values($this->compRubric);
    }

    public function simpanKomponen(GradingService $svc): void
    {
        $this->guardEdit();
        $this->resetValidation();
        try {
            $svc->saveComponent($this->programId, $this->periodId, $this->fase, [
                'name' => $this->compName, 'weight' => $this->compWeight, 'responsible_role' => $this->compRole,
                'parent_id' => $this->compParent, 'shares' => $this->compShares, 'rubric' => $this->compRubric,
            ], $this->compId);
            $this->notice = 'Komponen nilai disimpan. Versi konfigurasi naik; kelompok baru memakai konfigurasi ini.';
            $this->dispatch('tutup-modal', 'komponen');
        } catch (ValidationException $e) {
            foreach ($e->errors() as $k => $m) {
                $this->addError('comp_'.$k, $m[0]);
            }
        }
    }

    public function hapusKomponen(int $id, GradingService $svc): void
    {
        $this->guardEdit();
        try {
            $svc->deleteComponent($this->programId, $this->periodId, $id);
            $this->notice = 'Komponen dihapus.';
        } catch (RuleViolationException $e) {
            $this->addError('aksi', $e->reasons[0]->message ?? $e->getMessage());
        }
    }

    public function tambahSkala(): void
    {
        $this->scales[] = ['letter' => '', 'grade_point' => '', 'min_score' => '', 'max_score' => '', 'is_min_pass' => false, 'is_max_extra_window' => false];
    }

    public function hapusSkala(int $i): void
    {
        unset($this->scales[$i]);
        $this->scales = array_values($this->scales);
    }

    public function tandaiLulus(int $i): void
    {
        foreach ($this->scales as $k => $row) {
            $this->scales[$k]['is_min_pass'] = $k === $i;
        }
    }

    public function simpanSkala(GradingService $svc): void
    {
        $this->guardEdit();
        $this->resetValidation();
        try {
            $svc->saveScales($this->programId, $this->periodId, $this->scales);
            $this->loadScales();
            $this->notice = 'Skala nilai disimpan.';
        } catch (ValidationException $e) {
            $this->addError('scales', collect($e->errors())->flatten()->first());
        }
    }

    public function tambahKlasifikasi(): void
    {
        $this->classes[] = ['id' => null, 'name' => '', 'description' => ''];
    }

    public function hapusKlasifikasi(int $i): void
    {
        unset($this->classes[$i]);
        $this->classes = array_values($this->classes);
    }

    public function simpanKlasifikasi(GradingService $svc): void
    {
        $this->guardEdit();
        $this->resetValidation();
        try {
            $svc->saveClassifications($this->programId, $this->periodId, $this->classes);
            $this->loadClasses();
            $this->notice = 'Klasifikasi hasil disimpan.';
        } catch (ValidationException $e) {
            $this->addError('classes', collect($e->errors())->flatten()->first());
        }
    }

    public function render(GradingService $svc, PeriodReader $periods): View
    {
        $all = $svc->components($this->programId, $this->periodId, $this->fase);

        return view('modul1-grading::livewire.grading-settings', [
            'top' => $all->whereNull('parent_id')->values(),
            'children' => $all->whereNotNull('parent_id')->groupBy('parent_id'),
            'checks' => $svc->checks($this->programId, $this->periodId, $this->fase),
            'roles' => GradingService::ROLES,
            'phases' => GradingService::PHASES,
            'canEdit' => $this->canEdit(),
            'period' => $periods->find($this->periodId),
            'program' => $periods->studyProgram($this->programId),
        ]);
    }

    private function loadScales(): void
    {
        $this->scales = GradeScale::query()->where('study_program_id', $this->programId)->where('academic_period_id', $this->periodId)
            ->orderByDesc('min_score')->get()->map(fn ($g) => [
                'letter' => $g->letter, 'grade_point' => $this->num($g->grade_point), 'min_score' => $this->num($g->min_score),
                'max_score' => $this->num($g->max_score), 'is_min_pass' => $g->is_min_pass, 'is_max_extra_window' => $g->is_max_extra_window,
            ])->values()->all();
    }

    private function loadClasses(): void
    {
        $this->classes = ResultClassification::query()->where('study_program_id', $this->programId)->where('academic_period_id', $this->periodId)
            ->orderBy('order')->get()->map(fn ($r) => ['id' => $r->id, 'name' => $r->name, 'description' => (string) $r->description])->values()->all();
    }

    private function num(mixed $v): string
    {
        $s = (string) $v;

        return str_contains($s, '.') ? rtrim(rtrim($s, '0'), '.') : $s;
    }

    private function canView(): bool
    {
        /** @var User $u */
        $u = Auth::user();

        return $u->isBaaf() || $u->isCoordinatorOf($this->programId);
    }

    private function canEdit(): bool
    {
        /** @var User $u */
        $u = Auth::user();

        return $u->isCoordinatorOf($this->programId);
    }

    private function guardEdit(): void
    {
        abort_unless($this->canEdit(), 403);
    }
}
