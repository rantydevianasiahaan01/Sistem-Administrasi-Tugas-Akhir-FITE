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
use App\Modules\Modul2\Features\Revisions\Services\RevisionDemoStore;
use App\Modules\Modul2\Features\Revisions\Services\RevisionSubmissionService;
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

    public function mount(RevisionDemoStore $store): void
    {
        $group = $this->group();
        $scenario = request()->query('demo');

        if (is_string($scenario) && $this->demoAllowed()) {
            $store->applyScenario($group->id, $scenario, (int) auth()->id());
        }

        $latest = $store->latest($group->id);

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

    public function isiResponContoh(RevisionDemoStore $store): void
    {
        abort_unless($this->demoAllowed(), 403);
        $this->tanggapan = $store->sampleResponses();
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

    public function mintaKonfirmasi(RevisionDemoStore $store, RevisionSubmissionService $service): void
    {
        $this->galat = null;
        $this->validate();

        // Uji aturan F09.2 lebih dahulu agar modal hanya muncul untuk kiriman yang sah.
        $this->tampilkanKonfirmasi = $this->attempt($store, $service, $this->group(), 0) !== null;
    }

    public function batalKonfirmasi(): void
    {
        $this->tampilkanKonfirmasi = false;
    }

    public function kirim(RevisionDemoStore $store, RevisionSubmissionService $service, FileStorageService $files): void
    {
        $this->tampilkanKonfirmasi = false;
        $this->galat = null;
        $this->validate();

        $group = $this->group();

        if ($this->attempt($store, $service, $group, 0) === null) {
            return;
        }

        $upload = $this->berkasContoh ? $this->sampleFile() : $this->berkas;

        $metadata = $files->store($upload, new FileStoreRequest(
            uploadedBy: (int) auth()->id(),
            kind: 'revisi',
            rule: FileRule::pdfOnly(10),
            groupId: $group->id,
        ));

        $result = $this->attempt($store, $service, $group, $metadata->id);

        if ($result === null) {
            return;
        }

        $store->addSubmission($group->id, $result->submission, $metadata->originalName);
        $this->reset('berkas', 'berkasContoh');
    }

    public function render(RevisionDemoStore $store): View
    {
        $group = $this->group();

        return view('modul2-revisions::livewire.student-revision-page', [
            'lecturers' => $store->lecturers($group->id),
            'status' => $store->status($group->id),
            'openedAt' => $store->openedAt($group->id),
            'dueDate' => $store->dueDate($group->id),
            'decisions' => $store->decisions($group->id),
            'submissions' => $store->submissions($group->id),
            'canUpload' => $store->needsUpload($group->id),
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

    private function attempt(RevisionDemoStore $store, RevisionSubmissionService $service, GroupSummary $group, int $fileId): ?RevisionSubmissionResult
    {
        $sheets = array_column($store->lecturers($group->id), 'sheet');
        $responses = [];

        foreach ($sheets as $sheet) {
            $responses[] = new RevisionResponse($sheet->lecturerId, $sheet->version, (string) ($this->tanggapan[$sheet->lecturerId] ?? ''));
        }

        try {
            return $service->submit(
                currentStatus: $store->status($group->id),
                feedbackSheets: $sheets,
                fileId: $fileId,
                responses: $responses,
                submittedBy: (int) auth()->id(),
                note: $this->catatan,
                latest: $store->latest($group->id),
            );
        } catch (ValidationException $e) {
            foreach ($e->errors()['responses'] ?? [] as $message) {
                $this->addError('responses', $message);
            }
        } catch (RuleViolationException $e) {
            $this->galat = $e->getMessage();
        }

        return null;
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
