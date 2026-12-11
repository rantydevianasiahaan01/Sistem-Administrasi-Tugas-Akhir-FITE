<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Livewire;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Modules\Modul1\Features\Configuration\Models\RequiredDocument;
use App\Modules\Modul1\Features\Configuration\Models\Stage;
use App\Modules\Modul1\Features\Configuration\Services\ConfigurationScope;
use App\Modules\Modul1\Features\Configuration\Services\RequiredDocumentService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Halaman /konfigurasi/{studyProgram}/{period}/dokumen-wajib (FR-M01-04). Koordinator prodi
 * mengelola dokumen wajib per tahap; BAAF hanya melihat. Aturan di RequiredDocumentService.
 */
final class RequiredDocuments extends Component
{
    public int $studyProgram;

    public int $period;

    public ?int $stageId = null;

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    /** @var list<string> */
    public array $formats = ['pdf'];

    public int|string $maxSizeMb = 10;

    public string $scope = 'per_group';

    public bool $isRequired = true;

    public bool $needsCoordinator = false;

    public string $turnitinLimit = '';

    public string $genaiLimit = '';

    public ?string $notice = null;

    public ?string $problem = null;

    public function mount(ConfigurationScope $scope, int $studyProgram, int $period): void
    {
        $scope->authorizeView(Auth::user(), $studyProgram);
        $scope->period($studyProgram, $period);
        $this->studyProgram = $studyProgram;
        $this->period = $period;
        $this->stageId = $this->stages()->first()?->id;
    }

    public function create(): void
    {
        $this->authorizeEdit();
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->authorizeEdit();
        $doc = $this->doc($id);
        $this->resetForm();
        $this->editingId = $doc->id;
        $this->name = $doc->name;
        $this->formats = RequiredDocumentService::normalizeFormats($doc->allowed_formats);
        $this->maxSizeMb = $doc->max_size_mb;
        $this->scope = $doc->scope;
        $this->isRequired = $doc->is_required;
        $this->needsCoordinator = $doc->requires_coordinator_validation;
        $this->turnitinLimit = $doc->turnitin_limit === null ? '' : (string) $doc->turnitin_limit;
        $this->genaiLimit = $doc->genai_limit === null ? '' : (string) $doc->genai_limit;
        $this->showForm = true;
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    public function save(RequiredDocumentService $service): void
    {
        $this->authorizeEdit();
        $this->notice = $this->problem = null;
        $input = [
            'name' => $this->name, 'allowed_formats' => $this->formats, 'max_size_mb' => $this->maxSizeMb,
            'scope' => $this->scope, 'is_required' => $this->isRequired, 'requires_coordinator_validation' => $this->needsCoordinator,
            'turnitin_limit' => $this->turnitinLimit === '' ? null : $this->turnitinLimit,
            'genai_limit' => $this->genaiLimit === '' ? null : $this->genaiLimit,
        ];

        try {
            if ($this->editingId === null) {
                $service->create($this->stage(), $input);
            } else {
                $doc = $this->doc($this->editingId);
                $service->update($doc, $this->stage($doc->stage_id), $input);
            }
        } catch (ValidationException $e) {
            $map = ['allowed_formats' => 'formats', 'max_size_mb' => 'maxSizeMb', 'is_required' => 'isRequired', 'requires_coordinator_validation' => 'needsCoordinator',
                'turnitin_limit' => 'turnitinLimit', 'genai_limit' => 'genaiLimit'];
            foreach ($e->errors() as $key => $messages) {
                $this->addError($map[explode('.', $key)[0]] ?? $key, $messages[0]);
            }

            return;
        } catch (RuleViolationException $e) {
            $this->problem = $e->getMessage().' '.collect($e->reasons)->pluck('message')->implode(' ');

            return;
        }

        $this->notice = 'Dokumen wajib disimpan.';
        $this->resetForm();
    }

    public function toggleActive(int $id, RequiredDocumentService $service): void
    {
        $this->authorizeEdit();
        $doc = $this->doc($id);
        $service->update($doc, $this->stage($doc->stage_id), ['is_active' => ! $doc->is_active]);
        $this->notice = $doc->is_active ? 'Dokumen dinonaktifkan.' : 'Dokumen diaktifkan.';
    }

    public function delete(int $id, RequiredDocumentService $service): void
    {
        $this->authorizeEdit();
        $this->notice = $this->problem = null;
        $doc = $this->doc($id);
        try {
            $service->delete($doc, $this->stage($doc->stage_id));
            $this->notice = 'Dokumen wajib dihapus.';
        } catch (RuleViolationException $e) {
            $this->problem = $e->getMessage().' '.collect($e->reasons)->pluck('message')->implode(' ');
        }
    }

    public function render(ConfigurationScope $scope, PeriodReader $periods): View
    {
        $stages = $this->stages();

        return view('modul1-configuration::livewire.required-documents', [
            'stages' => $stages,
            'documents' => $this->stageId === null ? collect() : RequiredDocument::query()->where('stage_id', $this->stageId)->orderBy('id')->get(),
            'canEdit' => $scope->canEdit(Auth::user(), $this->studyProgram),
            'formatsAvailable' => RequiredDocumentService::knownFormats(),
            'programName' => $periods->studyProgram($this->studyProgram)->name,
            'periodName' => $periods->find($this->period)?->name,
        ]);
    }

    /** @return Collection<int, Stage> */
    private function stages()
    {
        return Stage::query()->where('study_program_id', $this->studyProgram)->where('academic_period_id', $this->period)
            ->orderBy('order')->get();
    }

    private function stage(?int $id = null): Stage
    {
        return Stage::query()->whereKey($id ?? $this->stageId)->where('study_program_id', $this->studyProgram)
            ->where('academic_period_id', $this->period)->firstOrFail();
    }

    private function doc(int $id): RequiredDocument
    {
        $doc = RequiredDocument::query()->findOrFail($id);
        $this->stage($doc->stage_id); // memastikan milik prodi-periode ini

        return $doc;
    }

    private function authorizeEdit(): void
    {
        app(ConfigurationScope::class)->authorizeEdit(Auth::user(), $this->studyProgram);
    }

    private function resetForm(): void
    {
        $this->reset(['showForm', 'editingId', 'name', 'formats', 'maxSizeMb', 'scope', 'isRequired', 'needsCoordinator', 'turnitinLimit', 'genaiLimit']);
        $this->resetErrorBag();
    }
}
