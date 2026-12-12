<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Livewire;

use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Modules\Modul1\Features\Configuration\Models\FormTemplate;
use App\Modules\Modul1\Features\Configuration\Services\ConfigurationScope;
use App\Modules\Modul1\Features\Configuration\Services\FormTemplateService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Halaman /konfigurasi/{studyProgram}/{period}/template-form (FR-M04-10 AC2–AC3). Koordinator prodi
 * mengunggah template MoM, LA, SPM Sempro (DOC/DOCX ≤ 5 MB); unggahan baru menggantikan versi aktif.
 */
final class FormTemplates extends Component
{
    use WithFileUploads;

    public int $studyProgram;

    public int $period;

    /** @var array<string, mixed> jenis → TemporaryUploadedFile */
    public array $uploads = [];

    public ?string $notice = null;

    public function mount(ConfigurationScope $scope, int $studyProgram, int $period): void
    {
        $scope->authorizeView(Auth::user(), $studyProgram);
        $scope->period($studyProgram, $period);
        $this->studyProgram = $studyProgram;
        $this->period = $period;
    }

    /** Bukan "upload": nama itu alias JavaScript Livewire ($wire.upload) sehingga wire:click tidak sampai ke server. */
    public function unggah(string $type, FormTemplateService $templates, ConfigurationScope $scope): void
    {
        $scope->authorizeEdit(Auth::user(), $this->studyProgram);
        $this->notice = null;
        $this->resetErrorBag("uploads.$type");
        $file = $this->uploads[$type] ?? null;
        if ($file === null) {
            $this->addError("uploads.$type", 'Pilih berkas DOC/DOCX lebih dulu.');

            return;
        }

        try {
            $templates->upload($this->studyProgram, $this->period, $type, $file, Auth::user(), 'file');
        } catch (ValidationException $e) {
            $this->addError("uploads.$type", collect($e->errors())->flatten()->first());

            return;
        }

        unset($this->uploads[$type]);
        $this->notice = 'Template '.(FormTemplate::TYPES[$type] ?? $type).' diperbarui. Versi sebelumnya dinonaktifkan.';
    }

    public function render(FormTemplateService $templates, ConfigurationScope $scope, PeriodReader $periods): View
    {
        $user = Auth::user();

        return view('modul1-configuration::livewire.form-templates', [
            'catalog' => $templates->catalog($this->studyProgram, $this->period, $user),
            'history' => $templates->history($this->studyProgram, $this->period)
                ->map(fn (FormTemplate $t) => $templates->present($t, $user))->groupBy('type'),
            'canEdit' => $scope->canEdit($user, $this->studyProgram),
            'programName' => $periods->studyProgram($this->studyProgram)->name,
            'periodName' => $periods->find($this->period)?->name,
        ]);
    }
}
