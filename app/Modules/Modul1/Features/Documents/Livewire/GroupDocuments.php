<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Documents\Livewire;

use App\Contracts\Modul1\Common\ContractException;
use App\Contracts\Modul1\Configuration\ConfigurationReader;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul2\Assessment\AssessmentPhase;
use App\Contracts\Modul2\Assessment\AssessmentStatusProvider;
use App\Modules\Modul1\Contracts\Configuration\RequiredDocumentTemplates;
use App\Modules\Modul1\Contracts\Configuration\StageDirectory;
use App\Modules\Modul1\Features\Documents\Models\DocumentSubmission;
use App\Modules\Modul1\Features\Documents\Services\DocumentPresenter;
use App\Modules\Modul1\Features\Documents\Services\DocumentsGate;
use App\Modules\Modul1\Features\Documents\Services\DocumentSubmissionService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Halaman /kelompok/{group}/dokumen (FR-M05-01): checklist dokumen per tahap, status, jendela timeline,
 * unggah sebagai draf → kirim oleh anggota (prototipe v6), dan validasi Koordinator untuk dokumen bertanda. Hak buka halaman dicek DocumentPageController.
 * Fase berurutan (12 Des 2026, sama dengan Kesiapan maju): kegiatan berikutnya tergembok sampai kegiatan sebelumnya selesai di Modul 2.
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

    public ?int $targetId = null;

    public string $catatan = '';

    public function mount(int $groupId, ConfigurationReader $config): void
    {
        $this->groupId = $groupId;
        [, $aktif, $terbuka] = $this->tahap($config);
        if ($this->stageId === null || ! in_array($this->stageId, $terbuka, true)) {
            $this->stageId = $aktif;
        }
    }

    /** Tab tergembok tidak dapat dipilih, juga lewat ?tahap= di URL. */
    public function updatedStageId(mixed $value): void
    {
        [, $aktif, $terbuka] = $this->tahap(app(ConfigurationReader::class));
        if (! in_array((int) $value, $terbuka, true)) {
            $this->stageId = $aktif;
        }
    }

    /**
     * Tahap utama urut konfigurasi (Seminar Proposal, Sidang TA-I, Seminar Hasil, Sidang TA-II); sub-tahap tidak dijadikan tab.
     * Aktif = tahap pertama yang belum selesai di Modul 2 (semua selesai: yang terakhir). Terbuka = tahap aktif dan sebelumnya.
     *
     * @return array{0: list<object>, 1: ?int, 2: list<int>}
     */
    private function tahap(ConfigurationReader $config): array
    {
        $stages = $config->snapshotForGroup($this->groupId)->stages;
        if (app()->bound(StageDirectory::class)) {
            $dir = app(StageDirectory::class);
            $stages = array_values(array_filter($stages, fn ($s) => $dir->find($s->id)?->parentId === null));
        }
        usort($stages, fn ($a, $b) => $a->order <=> $b->order);
        try {
            $selesai = collect(app(AssessmentStatusProvider::class)->forGroup($this->groupId))
                ->filter(fn ($s) => $s->phase === AssessmentPhase::Completed)->pluck('stageId')->all();
        } catch (\Throwable) {
            $selesai = [];
        }
        $terbuka = [];
        foreach ($stages as $s) {
            $terbuka[] = $s->id;
            if (! in_array($s->id, $selesai, true)) {
                break;
            }
        }

        return [$stages, $terbuka === [] ? null : end($terbuka), $terbuka];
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
            $documents->upload($groups->summary($this->groupId), (int) $this->stageId, $requiredDocumentId, $file, Auth::user(), draft: true);
            unset($this->uploads[$requiredDocumentId]);
            $this->notice = 'Draf tersimpan. Periksa berkasnya, lalu klik Kirim agar diteruskan ke pembimbing.';
        } catch (ValidationException $e) {
            $this->addError("uploads.$requiredDocumentId", collect($e->errors())->flatten()->first());
        } catch (ContractException $e) {
            $this->problem = trim($e->getMessage().' '.collect($e->reasons)->pluck('message')->implode(' '));
        }
    }

    /** Prototipe v6: kirim draf yang sudah diperiksa ke pembimbing. */
    public function kirim(int $submissionId, DocumentSubmissionService $documents): void
    {
        $this->aksi(function () use ($submissionId, $documents) {
            $documents->submit($this->submission($submissionId), Auth::user());
            $this->notice = 'Dokumen terkirim dan menunggu review pembimbing.';
        });
    }

    /** Kirim semua draf milik pengguna pada kegiatan aktif sekaligus. */
    public function kirimSemua(DocumentSubmissionService $documents, GroupAccessGate $groups): void
    {
        $this->aksi(function () use ($documents, $groups) {
            $n = 0;
            foreach ($documents->checklist($groups->summary($this->groupId), (int) $this->stageId) as $i) {
                $s = $i['submission'];
                if ($s->status === 'draft' && ($s->student_id === null || $s->student_id === Auth::id())) {
                    $documents->submit($s, Auth::user());
                    $n++;
                }
            }
            $this->notice = $n > 0 ? "$n dokumen terkirim dan menunggu review pembimbing." : 'Tidak ada draf untuk dikirim.';
        });
    }

    public function tarik(int $submissionId, DocumentSubmissionService $documents): void
    {
        $this->aksi(function () use ($submissionId, $documents) {
            $documents->withdraw($this->submission($submissionId), Auth::user());
            $this->notice = 'Dokumen ditarik menjadi draf. Ganti berkas lalu kirim ulang.';
        });
    }

    public function hapusDraf(int $submissionId, DocumentSubmissionService $documents): void
    {
        $this->aksi(function () use ($submissionId, $documents) {
            $documents->discardDraft($this->submission($submissionId), Auth::user());
            $this->notice = 'Draf dihapus.';
        });
    }

    /** Koordinator TA memvalidasi dokumen bertanda "divalidasi Koordinator TA" yang sudah disetujui pembimbing. */
    public function validasiKoor(int $submissionId, DocumentSubmissionService $documents): void
    {
        $this->aksi(function () use ($submissionId, $documents) {
            $documents->coordinatorDecide($this->submission($submissionId), Auth::user(), true, null);
            $this->notice = 'Dokumen divalidasi.';
        });
    }

    public function bukaKembalikan(int $submissionId): void
    {
        $this->targetId = $submissionId;
        $this->catatan = '';
        $this->resetErrorBag();
        $this->dispatch('buka-modal', 'kembalikan-dok-koor');
    }

    public function kembalikanKoor(DocumentSubmissionService $documents): void
    {
        $this->aksi(function () use ($documents) {
            $documents->coordinatorDecide($this->submission((int) $this->targetId), Auth::user(), false, $this->catatan);
            $this->notice = 'Dokumen dikembalikan ke kelompok.';
            $this->dispatch('tutup-modal', 'kembalikan-dok-koor');
        });
    }

    private function submission(int $id): DocumentSubmission
    {
        return DocumentSubmission::query()->where('ta_group_id', $this->groupId)->findOrFail($id);
    }

    private function aksi(callable $fn): void
    {
        $this->notice = $this->problem = null;
        $this->resetErrorBag();
        try {
            $fn();
        } catch (ValidationException $e) {
            $this->addError('catatan', collect($e->errors())->flatten()->first());
        } catch (ContractException $e) {
            $this->problem = trim($e->getMessage().' '.collect($e->reasons)->pluck('message')->implode(' '));
            $this->dispatch('tutup-modal');
        }
    }

    /** Dokumen wajib diubah Koordinator TA dari panel Kelola dokumen wajib: render ulang daftar. */
    #[On('dokumen-wajib-berubah')]
    public function segarkan(): void {}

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

        [$stages, $aktif, $terbuka] = $this->tahap($config);

        return view('modul1-documents::livewire.group-documents', [
            'group' => $group,
            'stages' => $stages,
            'aktifId' => $aktif,
            'terbuka' => $terbuka,
            'items' => $items,
            'window' => $window,
            'canUpload' => $access->isMember($group->id, $user->id) && $group->supervisorsPublished,
            'canReview' => $access->isSupervisor($group->id, $user->id) && $group->supervisorsPublished,
            'canValidate' => $access->isCoordinator($group->id, $user->id) && $group->supervisorsPublished,
            'canKelola' => $access->isCoordinator($group->id, $user->id),
            'userId' => $user->id,
            // 13 Des 2026: template per dokumen wajib yang diunggah Koordinator TA (kontrak internal Configuration).
            'templates' => app()->bound(RequiredDocumentTemplates::class)
                ? app(RequiredDocumentTemplates::class)->forIds(array_values(array_unique(array_map(fn ($d) => (int) $d['required_document_id'], $items))))
                : [],
        ]);
    }
}
