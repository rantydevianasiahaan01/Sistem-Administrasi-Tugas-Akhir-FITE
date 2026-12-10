<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Revisions\Livewire;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Files\FileRule;
use App\Contracts\Modul1\Files\FileStorageService;
use App\Contracts\Modul1\Files\FileStoreRequest;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul2\Features\Revisions\Data\RevisionResponse;
use App\Modules\Modul2\Features\Revisions\Data\RevisionSubmissionResult;
use App\Modules\Modul2\Features\Revisions\Models\Revision;
use App\Modules\Modul2\Features\Revisions\Services\RevisionSubmissionService;
use App\Modules\Modul2\Features\Revisions\Services\RevisionWorkspace;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * F09.2: halaman mahasiswa untuk mengunggah berkas revisi dan menanggapi setiap lembar masukan.
 * Temuan demo 23: revisi per tahap asesmen (4 tab dapat dipilih); tahap berikutnya terkunci sampai revisi
 * tahap sebelumnya disetujui seluruh dosen. Temuan demo 24: tanpa berkas/respon contoh.
 */
final class StudentRevisionPage extends Component
{
    use WithFileUploads;

    /** Tahap asesmen yang dipilih (stages.id). */
    #[Url(as: 'tahap', except: null)]
    public ?int $tahap = null;

    /** @var TemporaryUploadedFile|null */
    public $berkas = null;

    public string $catatan = '';

    /** @var array<int, string> tanggapan per lecturerId */
    public array $tanggapan = [];

    public bool $tampilkanKonfirmasi = false;

    /** 0 = berita acara, selain itu lecturerId lembar yang dibuka */
    public ?int $lembarTerbuka = null;

    public ?string $galat = null;

    public function mount(RevisionWorkspace $workspace): void
    {
        $group = $this->group();
        $tahapan = $workspace->stageOverview($group->id);

        if (collect($tahapan)->firstWhere('id', $this->tahap) === null) {
            // Bawaan: tahap pertama yang revisinya belum tuntas; bila semua tuntas, tahap terakhir yang punya revisi.
            $this->tahap = collect($tahapan)->first(fn (array $t): bool => $t['revision'] !== null && ! $t['cleared'])['id']
                ?? collect($tahapan)->filter(fn (array $t): bool => $t['revision'] !== null)->last()['id']
                ?? ($tahapan[0]['id'] ?? null);
        }

        $revision = $this->selectedRevision($workspace);

        if ($revision === null) {
            return;
        }

        $scenario = request()->query('demo');

        if (is_string($scenario) && $this->demoAllowed()) {
            match ($scenario) {
                'reset' => $workspace->resetDemo($revision),
                'tanpa-tenggat' => $workspace->clearDueDate($revision->refresh()),
                default => null,
            };
            $revision->refresh();
        }

        $this->muatKiriman($workspace, $revision);
    }

    /** Temuan demo 23: berpindah tab tahap asesmen. */
    public function pilihTahap(int $stageId, RevisionWorkspace $workspace): void
    {
        if (collect($workspace->stageOverview($this->group()->id))->firstWhere('id', $stageId) === null) {
            return;
        }

        $this->tahap = $stageId;
        $this->reset('berkas', 'catatan', 'tanggapan', 'tampilkanKonfirmasi', 'lembarTerbuka', 'galat');
        $this->resetValidation();

        $revision = $this->selectedRevision($workspace);
        if ($revision !== null) {
            $this->muatKiriman($workspace, $revision);
        }
    }

    public function updatedBerkas(): void
    {
        $this->validateOnly('berkas');
    }

    public function bukaLembar(int $lecturerId): void
    {
        $this->lembarTerbuka = $lecturerId;
    }

    public function tutupLembar(): void
    {
        $this->lembarTerbuka = null;
    }

    public function mintaKonfirmasi(RevisionWorkspace $workspace, RevisionSubmissionService $service): void
    {
        $this->galat = null;
        if (! $this->tahapTerbuka($workspace)) {
            return;
        }
        $this->validate();

        // Uji aturan F09.2 lebih dahulu agar modal hanya muncul untuk kiriman yang sah.
        $this->tampilkanKonfirmasi = $this->attempt($workspace, $service, $this->revision($workspace), 0) !== null;
    }

    public function batalKonfirmasi(): void
    {
        $this->tampilkanKonfirmasi = false;
    }

    public function kirim(RevisionWorkspace $workspace, RevisionSubmissionService $service, FileStorageService $files): void
    {
        $this->tampilkanKonfirmasi = false;
        $this->galat = null;
        if (! $this->tahapTerbuka($workspace)) {
            return;
        }
        $this->validate();

        $group = $this->group();
        $revision = $this->revision($workspace);

        if ($this->attempt($workspace, $service, $revision, 0) === null) {
            return;
        }

        $upload = $this->berkas;

        $metadata = $files->store($upload, new FileStoreRequest(
            uploadedBy: (int) auth()->id(),
            kind: 'revisi',
            rule: FileRule::pdfOnly(10),
            groupId: $group->id,
        ));

        $result = $this->attempt($workspace, $service, $revision, $metadata->id);

        if ($result === null) {
            return;
        }

        $workspace->saveSubmission($revision, $result);
        $this->reset('berkas');
    }

    public function render(RevisionWorkspace $workspace): View
    {
        $tahapan = $workspace->stageOverview($this->group()->id);
        $index = collect($tahapan)->search(fn (array $t): bool => $t['id'] === $this->tahap);
        $index = $index === false ? 0 : (int) $index;
        $terpilih = $tahapan[$index] ?? null;
        $navigasi = [
            'tahapan' => $tahapan,
            'terpilih' => $terpilih,
            // Tahap terkunci bila revisi tahap sebelumnya (yang ada di konfigurasi prodi) belum tuntas (temuan demo 23).
            'terkunciOleh' => ($terpilih['configured'] ?? false) ? RevisionWorkspace::blockingStage($tahapan, $index) : null,
        ];
        $revision = $terpilih['revision'] ?? null;

        if ($revision === null || $navigasi['terkunciOleh'] !== null) {
            return view('modul2-revisions::livewire.student-revision-page', ['revision' => null, ...$navigasi]);
        }

        return view('modul2-revisions::livewire.student-revision-page', [
            ...$navigasi,
            'revision' => $revision,
            'lecturers' => $workspace->lecturers($revision),
            'minutes' => $workspace->minutes($revision),
            'status' => $revision->status,
            'openedAt' => CarbonImmutable::instance($revision->due_set_at ?? $revision->created_at),
            'dueDate' => $revision->due_date === null ? null : CarbonImmutable::instance($revision->due_date),
            'decisions' => $workspace->decisions($revision),
            'submissions' => $workspace->submissions($revision),
            'canUpload' => $workspace->needsUpload($revision),
            'namaBerkas' => $this->berkas?->getClientOriginalName(),
        ]);
    }

    /** @return array<string, list<string>> */
    protected function rules(): array
    {
        return [
            'berkas' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'catatan' => ['nullable', 'string'],
        ];
    }

    /** @return array<string, string> */
    protected function messages(): array
    {
        return [
            'berkas.required' => 'Berkas revisi wajib diunggah.',
            'berkas.mimes' => 'Berkas revisi harus berformat PDF.',
            'berkas.max' => 'Ukuran berkas revisi maksimal 10 MB.',
        ];
    }

    private function attempt(RevisionWorkspace $workspace, RevisionSubmissionService $service, Revision $revision, int $fileId): ?RevisionSubmissionResult
    {
        $sheets = array_column($workspace->lecturers($revision), 'sheet');
        $responses = [];

        foreach ($sheets as $sheet) {
            $responses[] = new RevisionResponse($sheet->lecturerId, $sheet->version, (string) ($this->tanggapan[$sheet->lecturerId] ?? ''));
        }

        try {
            return $service->submit(
                currentStatus: $revision->status,
                feedbackSheets: $sheets,
                fileId: $fileId,
                responses: $responses,
                submittedBy: (int) auth()->id(),
                note: $this->catatan,
                latest: $workspace->latestSubmission($revision),
            );
        } catch (ValidationException $e) {
            foreach ($e->errors()['responses'] ?? [] as $message) {
                $this->addError('responses', $message);
            }
        } catch (RuleViolationException $e) {
            $this->galat = $e->reasons[0]->message ?? $e->getMessage();
        }

        return null;
    }

    /** Revisi kelompok pada tahap terpilih; 404 bila belum dibuka. */
    private function revision(RevisionWorkspace $workspace): Revision
    {
        return $this->selectedRevision($workspace) ?? abort(404, 'Revisi belum dibuka untuk kelompok Anda.');
    }

    private function selectedRevision(RevisionWorkspace $workspace): ?Revision
    {
        return $this->tahap === null ? null : $workspace->findForStage($this->group()->id, $this->tahap);
    }

    /** Server menolak kiriman bila revisi tahap sebelumnya belum tuntas (temuan demo 23/27). */
    private function tahapTerbuka(RevisionWorkspace $workspace): bool
    {
        $tahapan = $workspace->stageOverview($this->group()->id);
        $index = collect($tahapan)->search(fn (array $t): bool => $t['id'] === $this->tahap);

        $penghalang = $index === false ? null : RevisionWorkspace::blockingStage($tahapan, (int) $index);

        if ($penghalang !== null) {
            $this->galat = "Revisi belum bisa dilakukan pada tahap ini. Selesaikan revisi {$penghalang['name']} terlebih dahulu.";

            return false;
        }

        return true;
    }

    private function muatKiriman(RevisionWorkspace $workspace, Revision $revision): void
    {
        $latest = $workspace->latestSubmission($revision);

        if ($latest !== null) {
            $this->catatan = (string) $latest->note;
            foreach ($latest->responses as $response) {
                $this->tanggapan[$response->lecturerId] = $response->response;
            }
        }
    }

    /** Hanya mahasiswa anggota kelompok; diperiksa ulang pada setiap aksi. */
    private function group(): GroupSummary
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->account_type === AccountType::Student, 403);

        $gate = app(GroupAccessGate::class);

        foreach ($gate->summariesFor($user->id) as $summary) {
            if ($gate->isMember($summary->id, $user->id)) {
                return $summary;
            }
        }

        abort(403, 'Anda belum terdaftar pada kelompok tugas akhir.');
    }

    private function demoAllowed(): bool
    {
        return app()->environment('local', 'testing');
    }
}
