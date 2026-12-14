<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Livewire;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Modules\Modul1\Features\Configuration\Models\RequiredDocument;
use App\Modules\Modul1\Features\Configuration\Models\Stage;
use App\Modules\Modul1\Features\Configuration\Services\ConfigurationScope;
use App\Modules\Modul1\Features\Configuration\Services\RequiredDocumentService;
use App\Modules\Modul1\Features\Configuration\Services\RequiredDocumentTemplateService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Halaman /konfigurasi/{studyProgram}/{period}/dokumen-wajib (FR-M01-04). Koordinator prodi
 * mengelola dokumen wajib per tahap; BAAF hanya melihat. Aturan di RequiredDocumentService.
 *
 * 12 Des 2026: juga dapat ditanam (`tertanam`) di tab Dokumen ruang kelompok untuk satu tahap, sehingga Koordinator TA
 * menambah, mengubah, menonaktifkan, atau menghapus dokumen wajib langsung dari sana. Formulir berupa modal; setiap
 * perubahan memancarkan `dokumen-wajib-berubah` agar daftar dokumen kelompok ikut diperbarui.
 */
final class RequiredDocuments extends Component
{
    use WithFileUploads;

    /** Template berkas dokumen wajib (13 Des 2026), opsional. */
    public $template = null;

    /** Nama berkas template yang sedang aktif (formulir Ubah). */
    public ?string $templateNama = null;

    public bool $hapusTemplate = false;

    public int $studyProgram;

    public int $period;

    public ?int $stageId = null;

    public bool $tertanam = false;

    /** Ditanam di tab Konfigurasi Prodi: tanpa judul halaman, tab tahap tetap tampil. */
    public bool $tanpaJudul = false;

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

    public function mount(ConfigurationScope $scope, int $studyProgram, int $period, ?int $stageId = null, bool $tertanam = false, bool $tanpaJudul = false): void
    {
        $scope->authorizeView(Auth::user(), $studyProgram);
        $scope->period($studyProgram, $period);
        $this->studyProgram = $studyProgram;
        $this->period = $period;
        $this->tertanam = $tertanam;
        $this->tanpaJudul = $tanpaJudul;
        $stages = $this->stages();
        $this->stageId = $stageId !== null && $stages->contains('id', $stageId) ? $stageId : $stages->first()?->id;
    }

    public function create(): void
    {
        $this->authorizeEdit();
        $this->resetForm();
        $this->showForm = true;
        $this->dispatch('buka-modal', 'form-dokumen-wajib');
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
        $this->templateNama = $doc->template_file_id ? (DB::table('files')->where('id', $doc->template_file_id)->value('original_name') ?? 'Template') : null;
        $this->showForm = true;
        $this->dispatch('buka-modal', 'form-dokumen-wajib');
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    public function save(RequiredDocumentService $service, RequiredDocumentTemplateService $templates): void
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
            DB::transaction(function () use ($service, $templates, $input): void {
                if ($this->editingId === null) {
                    $doc = $service->create($this->stage(), $input);
                } else {
                    $doc = $this->doc($this->editingId);
                    $doc = $service->update($doc, $this->stage($doc->stage_id), $input);
                }
                if ($this->template !== null) {
                    $templates->store($doc, $this->template, Auth::user());
                } elseif ($this->hapusTemplate) {
                    $templates->remove($doc);
                }
            });
        } catch (ValidationException $e) {
            $map = ['template' => 'template', 'allowed_formats' => 'formats', 'max_size_mb' => 'maxSizeMb', 'is_required' => 'isRequired', 'requires_coordinator_validation' => 'needsCoordinator',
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
        $this->dispatch('tutup-modal', 'form-dokumen-wajib');
        $this->dispatch('dokumen-wajib-berubah');
    }

    public function toggleActive(int $id, RequiredDocumentService $service): void
    {
        $this->authorizeEdit();
        $doc = $this->doc($id);
        $aktif = ! $doc->is_active; // dibaca sebelum update: model ikut berubah setelahnya
        $service->update($doc, $this->stage($doc->stage_id), ['is_active' => $aktif]);
        $this->notice = $aktif ? 'Dokumen diaktifkan.' : 'Dokumen dinonaktifkan.';
        $this->dispatch('dokumen-wajib-berubah');
    }

    public function delete(int $id, RequiredDocumentService $service): void
    {
        $this->authorizeEdit();
        $this->notice = $this->problem = null;
        $doc = $this->doc($id);
        try {
            $n = $service->delete($doc, $this->stage($doc->stage_id));
            $this->notice = 'Dokumen wajib dihapus'.($n > 0 ? " beserta {$n} unggahan kelompok." : '.');
            $this->dispatch('dokumen-wajib-berubah');
        } catch (RuleViolationException $e) {
            $this->problem = $e->getMessage().' '.collect($e->reasons)->pluck('message')->implode(' ');
        }
    }

    public function render(ConfigurationScope $scope, PeriodReader $periods, RequiredDocumentService $service): View
    {
        $stages = $this->stages();
        $aktif = $stages->firstWhere('id', $this->stageId);
        $documents = $this->stageId === null ? collect() : RequiredDocument::query()->where('stage_id', $this->stageId)->orderBy('id')->get();

        return view('modul1-configuration::livewire.required-documents', [
            'stages' => $stages,
            'documents' => $documents,
            'unggahan' => $service->uploadCounts($documents->pluck('id')->map(fn ($v) => (int) $v)->all()),
            'canEdit' => $scope->canEdit(Auth::user(), $this->studyProgram),
            'formatsAvailable' => RequiredDocumentService::knownFormats(),
            'programName' => $periods->studyProgram($this->studyProgram)->name,
            'periodName' => $periods->find($this->period)?->name,
            'stage' => $aktif,
        ]);
    }

    /** Empat tahap utama (Seminar Proposal, Sidang TA-I, Seminar Hasil, Sidang TA-II); sub-tahap tidak dijadikan tab. @return Collection<int, Stage> */
    private function stages()
    {
        return Stage::query()->where('study_program_id', $this->studyProgram)->where('academic_period_id', $this->period)
            ->whereNull('parent_stage_id')->orderBy('order')->get();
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
        $this->reset(['showForm', 'editingId', 'name', 'formats', 'maxSizeMb', 'scope', 'isRequired', 'needsCoordinator', 'turnitinLimit', 'genaiLimit', 'template', 'templateNama', 'hapusTemplate']);
        $this->resetErrorBag();
    }
}
