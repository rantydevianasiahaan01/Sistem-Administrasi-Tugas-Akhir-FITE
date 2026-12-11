<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Documents\Livewire;

use App\Contracts\Modul1\Common\ContractException;
use App\Contracts\Modul1\Configuration\ConfigurationReader;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Modules\Modul1\Features\Documents\Services\DocumentPresenter;
use App\Modules\Modul1\Features\Documents\Services\DocumentsGate;
use App\Modules\Modul1\Features\Documents\Services\DocumentSubmissionService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Halaman /kelompok/{group}/dokumen (FR-M05-01): checklist dokumen per tahap, status, jendela timeline,
 * unggah/unggah ulang oleh anggota. Hak buka halaman dicek DocumentPageController.
 */
final class GroupDocuments extends Component
{
    use WithFileUploads;

    public int $groupId;

    #[Url(as: 'tahap')]
    public ?int $stageId = null;

    /** @var array<int|string, mixed> id dokumen wajib → TemporaryUploadedFile */
    public array $uploads = [];

    public ?string $notice = null;

    public ?string $problem = null;

    public function mount(int $groupId, ConfigurationReader $config): void
    {
        $this->groupId = $groupId;
        $stages = $config->snapshotForGroup($groupId)->stages;
        if ($this->stageId === null || ! collect($stages)->contains('id', $this->stageId)) {
            $this->stageId = $stages[0]->id ?? null;
        }
    }

    /** Bukan "upload": nama itu alias JavaScript Livewire ($wire.upload) sehingga wire:click tidak sampai ke server. */
    public function unggah(int $requiredDocumentId, DocumentSubmissionService $documents, GroupAccessGate $groups): void
    {
        $this->notice = $this->problem = null;
        $this->resetErrorBag();
        $file = $this->uploads[$requiredDocumentId] ?? null;
        if ($file === null) {
            $this->addError("uploads.$requiredDocumentId", 'Pilih berkas lebih dulu.');

            return;
        }
        try {
            $documents->upload($groups->summary($this->groupId), (int) $this->stageId, $requiredDocumentId, $file, Auth::user());
            unset($this->uploads[$requiredDocumentId]);
            $this->notice = 'Dokumen diunggah dan menunggu review pembimbing.';
        } catch (ValidationException $e) {
            $this->addError("uploads.$requiredDocumentId", collect($e->errors())->flatten()->first());
        } catch (ContractException $e) {
            $this->problem = trim($e->getMessage().' '.collect($e->reasons)->pluck('message')->implode(' '));
        }
    }

    public function render(ConfigurationReader $config, GroupAccessGate $groups, DocumentSubmissionService $documents, DocumentPresenter $presenter, DocumentsGate $access): View
    {
        $user = Auth::user();
        $group = $groups->summary($this->groupId);
        $items = [];
        $window = null;
        if ($this->stageId !== null) {
            try {
                $items = array_map(fn ($i) => $presenter->submission($i['submission'], $user, $i['required']), $documents->checklist($group, $this->stageId));
                $window = $documents->window($group->id, $this->stageId);
            } catch (ContractException) {
                $items = [];
            }
        }

        return view('modul1-documents::livewire.group-documents', [
            'group' => $group,
            'stages' => $config->snapshotForGroup($this->groupId)->stages,
            'items' => $items,
            'window' => $window,
            'canUpload' => $access->isMember($group->id, $user->id) && $group->supervisorsPublished,
            'canReview' => $access->isSupervisor($group->id, $user->id) && $group->supervisorsPublished,
            'userId' => $user->id,
        ]);
    }
}
