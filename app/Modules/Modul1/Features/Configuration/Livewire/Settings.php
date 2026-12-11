<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Livewire;

use App\Contracts\Modul1\Common\ContractException;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\MasterData\PeriodData;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Modules\Modul1\Features\Configuration\Data\ParameterRules;
use App\Modules\Modul1\Features\Configuration\Models\Stage;
use App\Modules\Modul1\Features\Configuration\Services\ConfigurationCopier;
use App\Modules\Modul1\Features\Configuration\Services\ConfigurationScope;
use App\Modules\Modul1\Features\Configuration\Services\ProfileService;
use App\Modules\Modul1\Features\Configuration\Services\StageService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Konfigurasi Prodi (Figma K19; FR-M01-01 profil, FR-M01-02 tahapan). Koordinator TA mengubah
 * konfigurasi prodinya pada periode aktif; perubahan nilai menaikkan versi (ConfigurationVersion).
 */
final class Settings extends Component
{
    public string $tab = 'profil';

    /** @var array<string, mixed> */
    public array $p = [];

    public bool $useQuota = false;

    // Form tahapan
    public string $stageName = '';

    public string $stagePhase = 'ta_1';

    public string $stageMode = 'approval_chain';

    /** @var list<string> */
    public array $stageSteps = ['supervisor', 'coordinator'];

    public ?string $notice = null;

    /** Salin konfigurasi (FR-M01-08). */
    public string $copySource = '';

    public bool $copyOverwrite = false;

    public ?string $problem = null;

    public function mount(ProfileService $profiles, ConfigurationScope $scope): void
    {
        $user = Auth::user();
        abort_unless($user->study_program_id !== null && $scope->canEdit($user, $user->study_program_id), 403);
        $period = $this->period();
        $config = $period ? $profiles->find($user->study_program_id, $period->id) : null;
        $this->p = $config?->parameters ?? [
            'max_group_members' => 3, 'co_supervisor_count' => 1,
            'min_guidance' => ['count' => 8, 'per' => 'phase', 'semester' => 10], 'lecturer_quota' => ['count' => 6, 'per' => 'group'],
            'inactive_weeks_n' => 2, 'la_frequency' => 'weekly', 'la_deadline' => ['day' => 'fri', 'time' => '23:59'],
            'timeline_weeks' => ['first' => 1, 'last' => 22], 'extra_window_label' => 'Tambahan',
            'group_code_format' => 'TA{code}-{period}-{seq:02}',
        ];
        $this->useQuota = ! empty($this->p['lecturer_quota']);
        $this->p['lecturer_quota'] ??= ['count' => 6, 'per' => 'group'];
        $this->p['min_guidance']['semester'] ??= 10;
    }

    public function saveProfile(ProfileService $profiles): void
    {
        $this->notice = $this->problem = null;
        $period = $this->period();
        if ($period === null) {
            $this->problem = 'Prodi belum punya periode aktif. Aktifkan periode di Pengaturan → Periode.';

            return;
        }
        $params = $this->p;
        if (! $this->useQuota) {
            $params['lecturer_quota'] = null;
        }
        $rules = collect(ParameterRules::rules())->mapWithKeys(fn ($r, $k) => [str_replace('parameters', 'p', $k) => $r])->all();
        $rules['p.timeline_weeks.last'] = ['required', 'integer', 'gt:p.timeline_weeks.first', 'max:52'];
        $messages = collect(ParameterRules::messages())->mapWithKeys(fn ($m, $k) => [str_replace('parameters', 'p', $k) => $m])->all();
        validator(['p' => $params], $rules, $messages)->validate();

        $config = $profiles->save((int) Auth::user()->study_program_id, $period->id, $params);
        $this->notice = "Konfigurasi disimpan (versi {$config->version}). Kelompok yang sudah berjalan tetap memakai snapshot lamanya.";
    }

    public function addStage(StageService $stages): void
    {
        $this->notice = $this->problem = null;
        $this->validate([
            'stageName' => ['required', 'string', 'max:100'],
            'stagePhase' => ['required', 'in:ta_1,ta_2'],
            'stageMode' => ['required', 'in:approval_chain,timeline_only'],
            'stageSteps' => ['array', 'max:5'],
            'stageSteps.*' => ['in:supervisor,coordinator'],
        ], ['stageName.required' => 'Nama tahap wajib diisi.']);
        $period = $this->period();
        try {
            $stages->create((int) Auth::user()->study_program_id, (int) $period?->id, [
                'name' => $this->stageName, 'phase' => $this->stagePhase, 'mode' => $this->stageMode,
                'approval_steps' => $this->stageMode === 'approval_chain' ? array_values($this->stageSteps) : [],
            ]);
            $this->notice = "Tahap \"{$this->stageName}\" ditambahkan.";
            $this->reset(['stageName', 'stagePhase', 'stageMode', 'stageSteps']);
        } catch (ContractException $e) {
            $this->problem = $e->getMessage();
        } catch (ValidationException $e) {
            $this->problem = collect($e->errors())->flatten()->first();
        }
    }

    public function toggleStage(int $id, StageService $stages): void
    {
        $stage = $this->stage($id);
        try {
            $stages->setActive($stage, ! $stage->is_active);
            $this->notice = "Tahap \"{$stage->name}\" ".($stage->is_active ? 'diaktifkan.' : 'dinonaktifkan.');
        } catch (ContractException $e) {
            $this->problem = $e->getMessage();
        }
    }

    public function moveStage(int $id, int $dir, StageService $stages): void
    {
        $list = $stages->list((int) Auth::user()->study_program_id, (int) $this->period()?->id)->pluck('id')->values()->all();
        $i = array_search($id, $list, true);
        $j = $i + $dir;
        if ($i === false || $j < 0 || $j >= count($list)) {
            return;
        }
        [$list[$i], $list[$j]] = [$list[$j], $list[$i]];
        $stages->reorder((int) Auth::user()->study_program_id, (int) $this->period()?->id, $list);
    }

    public function deleteStage(int $id, StageService $stages): void
    {
        $stage = $this->stage($id);
        try {
            $stages->delete($stage);
            $this->notice = "Tahap \"{$stage->name}\" dihapus.";
        } catch (ContractException $e) {
            $this->problem = $e->getMessage();
        }
    }

    public function copyConfig(ConfigurationCopier $copier, ConfigurationScope $scope): void
    {
        $user = auth()->user();
        abort_unless($user !== null && $scope->canEdit($user, (int) $user->study_program_id), 403);
        $period = $this->period();
        $this->notice = $this->problem = null;
        if ($period === null || $this->copySource === '') {
            $this->problem = 'Pilih periode sumber.';

            return;
        }
        try {
            $n = $copier->copy((int) $user->study_program_id, (int) $this->copySource, $period->id, $this->copyOverwrite);
        } catch (RuleViolationException $e) {
            $this->problem = $e->reasons[0]->message ?? $e->getMessage();

            return;
        }
        $this->mount(app(ProfileService::class), $scope);
        $this->notice = "Konfigurasi disalin: {$n['stages']} tahap, {$n['eligibility_requirements']} syarat kelayakan, {$n['assessment_components']} komponen nilai, {$n['grade_scales']} skala nilai, {$n['timeline_activities']} kegiatan timeline.";
        $this->dispatch('tutup-modal', 'salin-konfigurasi');

    }

    public function render(StageService $stages, ProfileService $profiles): View
    {
        $user = Auth::user();
        $period = $this->period();

        return view('modul1-configuration::livewire.settings', [
            'period' => $period,
            'config' => $period ? $profiles->find($user->study_program_id, $period->id) : null,
            'stages' => $period ? $stages->list($user->study_program_id, $period->id) : collect(),
            'sourcePeriods' => $period ? array_values(array_filter(app(PeriodReader::class)->forStudyProgram((int) $user->study_program_id),
                fn ($p) => $p->id !== $period->id)) : [],
            'programCode' => DB::table('study_programs')->where('id', $user->study_program_id)->value('code'),
            'days' => ['mon' => 'Senin', 'tue' => 'Selasa', 'wed' => 'Rabu', 'thu' => 'Kamis', 'fri' => 'Jumat', 'sat' => 'Sabtu', 'sun' => 'Minggu'],
        ]);
    }

    private function period(): ?PeriodData
    {
        return app(PeriodReader::class)->activePeriod((int) Auth::user()->study_program_id);
    }

    private function stage(int $id): Stage
    {
        $stage = Stage::query()->findOrFail($id);
        abort_unless($stage->study_program_id === Auth::user()->study_program_id, 403);

        return $stage;
    }
}
