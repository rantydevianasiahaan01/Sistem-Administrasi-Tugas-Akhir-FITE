<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Registration\Livewire;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Modules\Modul1\Features\Registration\Models\EligibilityRequirement;
use App\Modules\Modul1\Features\Registration\Services\EligibilityRequirementService;
use App\Modules\Modul1\Features\Registration\Services\RegistrationScope;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Halaman /konfigurasi/{studyProgram}/{period}/syarat-kelayakan (FR-M01-05). Koordinator prodi
 * mengelola syarat (tipe nilai, minimum, alternatif setara, wajib bukti) dan menonaktifkannya per periode.
 */
final class EligibilityRequirements extends Component
{
    public int $studyProgram;

    public int $period;

    /** Ditanam di tab Syarat Konfigurasi Prodi: tanpa judul halaman. */
    public bool $tertanam = false;

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $valueType = 'number';

    public string $minValue = '';

    /** @var list<array{name: string, min_value: string}> */
    public array $alternatives = [];

    public bool $requiresProof = true;

    public ?string $notice = null;

    public ?string $problem = null;

    public function mount(RegistrationScope $scope, int $studyProgram, int $period, bool $tertanam = false): void
    {
        $scope->configPeriod($studyProgram, $period);
        $scope->authorizeConfigEdit(Auth::user(), $studyProgram);
        $this->studyProgram = $studyProgram;
        $this->period = $period;
        $this->tertanam = $tertanam;
    }

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $q = $this->find($id);
        $this->resetForm();
        $this->editingId = $q->id;
        $this->name = $q->name;
        $this->valueType = $q->value_type;
        $this->minValue = (string) $q->min_value;
        $this->alternatives = array_map(fn ($a) => ['name' => (string) $a['name'], 'min_value' => (string) ($a['min_value'] ?? '')], $q->alternatives ?? []);
        $this->requiresProof = $q->requires_proof;
        $this->showForm = true;
    }

    public function addAlternative(): void
    {
        $this->alternatives[] = ['name' => '', 'min_value' => ''];
    }

    public function removeAlternative(int $index): void
    {
        unset($this->alternatives[$index]);
        $this->alternatives = array_values($this->alternatives);
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    public function save(EligibilityRequirementService $service): void
    {
        $this->notice = $this->problem = null;
        $this->resetErrorBag();
        $input = [
            'name' => $this->name, 'value_type' => $this->valueType,
            'min_value' => $this->minValue === '' ? null : $this->minValue,
            'alternatives' => array_values(array_filter($this->alternatives, fn ($a) => trim($a['name']) !== '')) ?: null,
            'requires_proof' => $this->requiresProof,
        ];
        try {
            $this->editingId === null
                ? $service->create($this->studyProgram, $this->period, $input)
                : $service->update($this->find($this->editingId), $input);
        } catch (ValidationException $e) {
            $map = ['value_type' => 'valueType', 'min_value' => 'minValue', 'requires_proof' => 'requiresProof'];
            foreach ($e->errors() as $key => $messages) {
                $this->addError($map[$key] ?? (str_starts_with($key, 'alternatives') ? 'alternatives' : $key), $messages[0]);
            }

            return;
        }
        $this->notice = 'Syarat kelayakan disimpan.';
        $this->resetForm();
    }

    public function toggle(int $id, EligibilityRequirementService $service): void
    {
        $q = $this->find($id);
        $service->setActive($q, ! $q->is_active);
        $this->notice = $q->is_active ? 'Syarat diaktifkan kembali.' : 'Syarat dinonaktifkan untuk periode ini.';
    }

    public function delete(int $id, EligibilityRequirementService $service): void
    {
        $this->notice = $this->problem = null;
        try {
            $service->delete($this->find($id));
            $this->notice = 'Syarat dihapus.';
        } catch (RuleViolationException $e) {
            $this->problem = $e->getMessage().' '.collect($e->reasons)->pluck('message')->implode(' ');
        }
    }

    public function render(EligibilityRequirementService $service, RegistrationScope $scope): View
    {
        return view('modul1-registration::livewire.eligibility-requirements', [
            'items' => $service->list($this->studyProgram, $this->period),
            'periodName' => $scope->period($this->period)?->name,
            'letters' => EligibilityRequirementService::LETTERS,
        ]);
    }

    private function find(int $id): EligibilityRequirement
    {
        app(RegistrationScope::class)->authorizeConfigEdit(Auth::user(), $this->studyProgram);

        return EligibilityRequirement::query()->whereKey($id)
            ->where('study_program_id', $this->studyProgram)->where('academic_period_id', $this->period)->firstOrFail();
    }

    private function resetForm(): void
    {
        $this->reset(['showForm', 'editingId', 'name', 'valueType', 'minValue', 'alternatives', 'requiresProof']);
        $this->resetErrorBag();
    }
}
