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
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * F09.2: halaman mahasiswa untuk mengunggah berkas revisi dan menanggapi setiap lembar masukan.
 */
final class StudentRevisionPage extends Component
{
    use WithFileUploads;

    private const SAMPLE_FILE_NAME = 'Proposal_TAIF-1_Revisi.pdf';

    /** Contoh tanggapan per peran dosen (hanya untuk demo lokal). */
    private const SAMPLE_RESPONSES = [
        'examiner_1' => 'Ditambahkan subbab 3.4.2 berisi precision@5 dan nDCG@10 serta skenario uji 5-fold.',
        'examiner_2' => 'Ditambahkan baseline TF-IDF pada Tabel 3.3 dan dibandingkan di Bab 4.',
        'supervisor_1' => 'Korpus dibatasi 412 abstrak TA FITE 2015–2026 (Bab 1.4 butir 2).',
        'supervisor_2' => 'Ditambahkan persamaan cosine similarity dan normalisasi L2 pada Bab 2.3.',
    ];

    /** @var TemporaryUploadedFile|null */
    public $berkas = null;

    public bool $berkasContoh = false;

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
        $revision = $workspace->find($group->id);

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

        $latest = $workspace->latestSubmission($revision);

        if ($latest !== null) {
            $this->catatan = (string) $latest->note;
            foreach ($latest->responses as $response) {
                $this->tanggapan[$response->lecturerId] = $response->response;
            }
        }
    }

    public function updatedBerkas(): void
    {
        $this->berkasContoh = false;
        $this->validateOnly('berkas');
    }

    public function gunakanBerkasContoh(): void
    {
        abort_unless($this->demoAllowed(), 403);
        $this->reset('berkas');
        $this->resetValidation('berkas');
        $this->berkasContoh = true;
    }

    public function isiResponContoh(RevisionWorkspace $workspace): void
    {
        abort_unless($this->demoAllowed(), 403);

        $revision = $this->revision($workspace);
        $this->tanggapan = [];

        foreach ($workspace->lecturers($revision) as $dosen) {
            $this->tanggapan[$dosen['id']] = self::SAMPLE_RESPONSES[$dosen['role']] ?? 'Sudah diperbaiki sesuai masukan.';
        }

        $this->resetValidation();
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
        $this->validate();

        $group = $this->group();
        $revision = $this->revision($workspace);

        if ($this->attempt($workspace, $service, $revision, 0) === null) {
            return;
        }

        $upload = $this->berkasContoh ? $this->sampleFile() : $this->berkas;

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
        $this->reset('berkas', 'berkasContoh');
    }

    public function render(RevisionWorkspace $workspace): View
    {
        $revision = $workspace->find($this->group()->id);

        if ($revision === null) {
            return view('modul2-revisions::livewire.student-revision-page', ['revision' => null]);
        }

        return view('modul2-revisions::livewire.student-revision-page', [
            'revision' => $revision,
            'lecturers' => $workspace->lecturers($revision),
            'minutes' => $workspace->minutes($revision),
            'status' => $revision->status,
            'openedAt' => CarbonImmutable::instance($revision->due_set_at ?? $revision->created_at),
            'dueDate' => $revision->due_date === null ? null : CarbonImmutable::instance($revision->due_date),
            'decisions' => $workspace->decisions($revision),
            'submissions' => $workspace->submissions($revision),
            'canUpload' => $workspace->needsUpload($revision),
            'demo' => $this->demoAllowed(),
            'namaBerkas' => $this->berkasContoh ? self::SAMPLE_FILE_NAME : $this->berkas?->getClientOriginalName(),
        ]);
    }

    /** @return array<string, list<string>> */
    protected function rules(): array
    {
        return [
            'berkas' => $this->berkasContoh ? ['nullable'] : ['required', 'file', 'mimes:pdf', 'max:10240'],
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

    /** Revisi kelompok mahasiswa; 404 bila belum dibuka. */
    private function revision(RevisionWorkspace $workspace): Revision
    {
        return $workspace->find($this->group()->id) ?? abort(404, 'Revisi belum dibuka untuk kelompok Anda.');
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

    private function sampleFile(): UploadedFile
    {
        abort_unless($this->demoAllowed(), 403);

        $path = (string) tempnam(sys_get_temp_dir(), 'rev');
        file_put_contents($path, "%PDF-1.4\n%%EOF");

        return new UploadedFile($path, self::SAMPLE_FILE_NAME, 'application/pdf', null, true);
    }
}
