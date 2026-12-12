<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Submissions\Livewire;

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Models\User;
use App\Modules\Modul2\Features\Submissions\Data\StageViewItem;
use App\Modules\Modul2\Features\Submissions\Data\SubmissionStatus;
use App\Modules\Modul2\Features\Submissions\Services\SchedulingStatusPresenter;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Komponen Livewire halaman Pengajuan Seminar/Sidang Mahasiswa (F06.1 & F06.2 — PageMhsAjuan),
 * termasuk status penjadwalan M07 setelah approval akhir Koordinator TA
 * (Menunggu Jadwal Koordinator → Menunggu Ruang & Zoom BAAF).
 */
final class StudentSubmissionPage extends Component
{
    use WithFileUploads;

    public ?int $groupId = null;

    public ?int $selectedStageId = null;

    /** @var UploadedFile|mixed|null */
    public $berkasPengajuan = null;

    public string $labelBerkas = '';

    public string $catatanPengajuan = '';

    public ?string $successBanner = null;

    public ?string $errorBanner = null;

    /** @var list<string> */
    public array $errorReasons = [];

    /** Menampilkan modal konfirmasi "Ajukan <Tahap>?" (alur PageMhsAjuan). */
    public bool $tampilkanKonfirmasi = false;

    /** Kunci baris berkas yang sedang dibuka melalui tombol "Lihat". */
    public ?string $pratinjauKey = null;

    /** Parameter pratinjau skenario gate lokal (mis. ?simulasi=gate-gagal). */
    #[Url(as: 'simulasi', except: '')]
    public string $simulasi = '';

    /** Tahap untuk pratinjau status M07 (?simulasi=menunggu-jadwal|menunggu-baaf&tahap=sempro|ta1|semhas|ta2). */
    #[Url(as: 'tahap', except: '')]
    public string $tahap = '';

    public function mount(SubmissionService $service, ?int $groupId = null): void
    {
        if (
            $this->simulasi === ''
            && app()->environment(['local', 'testing'])
            && app()->bound('request')
            && strtolower(trim((string) request()->query('gate', ''))) === 'gagal'
        ) {
            $this->simulasi = 'gate-gagal';
        }

        /** @var User $user */
        $user = Auth::user();

        if ($groupId !== null) {
            try {
                $context = $service->authorizeGroupContext($groupId, $user);
            } catch (ResourceNotFoundException) {
                abort(404);
            } catch (NotAuthorizedException $e) {
                abort(403, $e->getMessage());
            }

            $this->groupId = $groupId;
            $this->selectedStageId = $service->activeStageForGroup($context['summary'])->id;

            return;
        }

        $group = $service->resolveStudentGroup($user);
        if ($group !== null) {
            $this->groupId = $group->id;
            $this->selectedStageId = $service->activeStageForGroup($group)->id;
        }

        if ($this->groupId !== null && SchedulingStatusPresenter::isSimulation($this->simulasi)) {
            $this->selectedStageId = $this->activeSimulationStage(app(SchedulingStatusPresenter::class))->id;
        }
    }

    public function selectStage(int $stageId, SubmissionService $service): void
    {
        $this->clearFeedback();
        $this->resetValidation();
        $this->tampilkanKonfirmasi = false;
        $this->pratinjauKey = null;

        if ($this->groupId === null) {
            return;
        }

        /** @var User $user */
        $user = Auth::user();
        $context = $service->authorizeGroupContext($this->groupId, $user);

        $stages = SchedulingStatusPresenter::isSimulation($this->simulasi)
            ? app(SchedulingStatusPresenter::class)->simulationStages($this->tahap)
            : $service->stagesForGroup($context['summary']);

        foreach ($stages as $stage) {
            if ($stage->id === $stageId) {
                $this->selectedStageId = $stageId;

                return;
            }
        }
    }

    public function refreshGate(): void
    {
        $this->clearFeedback();
    }

    public function updatedBerkasPengajuan(): void
    {
        $this->errorBanner = null;
        $this->errorReasons = [];

        $this->validateOnly('berkasPengajuan', $this->uploadRules(), $this->uploadMessages());
    }

    /**
     * Membuka modal konfirmasi "Ajukan <Tahap>?" saat tombol aksi diklik (F06.1).
     */
    public function mintaKonfirmasi(SubmissionService $service): void
    {
        $this->clearFeedback();
        $this->pratinjauKey = null;

        if ($this->groupId === null || $this->selectedStageId === null) {
            return;
        }

        /** @var User $user */
        $user = Auth::user();

        try {
            $context = $service->authorizeGroupContext($this->groupId, $user);
        } catch (NotAuthorizedException $e) {
            abort(403, $e->getMessage());
        }

        if (! $context['canSubmit']) {
            abort(403, 'Hanya anggota kelompok yang dapat mengirim pengajuan seminar/sidang.');
        }

        $targetStage = $this->findStage($service->stagesForGroup($context['summary']), $this->selectedStageId);
        if ($targetStage === null || ! $targetStage->isActive() || ! $targetStage->isBackedByContract) {
            $this->errorBanner = 'Hanya kegiatan pada tahap aktif kelompok yang dapat diajukan.';

            return;
        }

        $gate = $service->evaluateGate(
            $this->groupId,
            $this->selectedStageId,
            $this->simulasi !== '' ? $this->simulasi : null,
        );
        if (! $gate->passed) {
            return;
        }

        if ($this->berkasPengajuan !== null) {
            $this->validate($this->uploadRules(), $this->uploadMessages());
        }

        $this->tampilkanKonfirmasi = true;
    }

    public function batalKonfirmasi(): void
    {
        $this->tampilkanKonfirmasi = false;
    }

    public function bukaPratinjau(string $rowKey): void
    {
        $this->tampilkanKonfirmasi = false;
        $this->pratinjauKey = $rowKey;
    }

    public function tutupPratinjau(): void
    {
        $this->pratinjauKey = null;
    }

    public function submit(SubmissionService $service): void
    {
        $this->clearFeedback();
        $this->tampilkanKonfirmasi = false;

        if ($this->groupId === null || $this->selectedStageId === null) {
            $this->errorBanner = 'Kelompok Tugas Akhir aktif tidak ditemukan.';

            return;
        }

        if ($this->getErrorBag()->has('berkasPengajuan')) {
            $this->errorBanner = 'Unggah berkas pengajuan gagal. Pengajuan tidak disimpan, periksa kembali berkas PDF Anda.';

            return;
        }

        /** @var User $user */
        $user = Auth::user();

        try {
            $context = $service->authorizeGroupContext($this->groupId, $user);
        } catch (NotAuthorizedException $e) {
            abort(403, $e->getMessage());
        }

        if (! $context['canSubmit']) {
            abort(403, 'Hanya anggota kelompok yang dapat mengirim pengajuan seminar/sidang.');
        }

        $targetStage = $this->findStage($service->stagesForGroup($context['summary']), $this->selectedStageId);
        if ($targetStage === null || ! $targetStage->isActive() || ! $targetStage->isBackedByContract) {
            $this->errorBanner = 'Hanya kegiatan pada tahap aktif kelompok yang dapat diajukan.';

            return;
        }

        $existing = $service->findSubmission($this->groupId, $this->selectedStageId);
        if ($existing !== null && $existing->isActiveInProgress()) {
            $this->errorBanner = "Pengajuan {$targetStage->name} sedang diproses ({$existing->status->label()}) dan tidak dapat dikirim ganda.";

            return;
        }

        if ($this->berkasPengajuan !== null || $this->labelBerkas !== '' || $this->catatanPengajuan !== '') {
            try {
                $this->validate($this->uploadRules(), $this->uploadMessages());
            } catch (ValidationException $e) {
                $firstMessage = collect($e->errors())->flatten()->first();
                $this->errorBanner = is_string($firstMessage)
                    ? "Pengajuan tidak disimpan: {$firstMessage}"
                    : 'Pengajuan tidak disimpan karena berkas pengajuan belum valid.';

                throw $e;
            }
        }

        $wasRejected = $existing?->status === SubmissionStatus::Rejected;

        try {
            $file = $this->berkasPengajuan instanceof UploadedFile ? $this->berkasPengajuan : null;
            $record = $service->submit(
                groupId: $this->groupId,
                stageId: $this->selectedStageId,
                user: $user,
                uploadedFile: $file,
                note: $this->catatanPengajuan,
                fileLabel: $this->labelBerkas,
                simulationScenario: $this->simulasi !== '' ? $this->simulasi : null,
            );

            $this->reset(['berkasPengajuan', 'labelBerkas', 'catatanPengajuan']);
            $this->resetValidation();

            $actionWord = $wasRejected ? 'Pengajuan ulang' : 'Pengajuan';
            $this->successBanner = "{$actionWord} {$targetStage->name} berhasil dikirim (Siklus #{$record->cycle}) dan lolos pemeriksaan Gate Otomatis. Saat ini menunggu persetujuan Dosen Pembimbing.";
        } catch (ValidationException $e) {
            $messages = $e->errors();
            if (isset($messages['file'])) {
                foreach ($messages['file'] as $msg) {
                    $this->addError('berkasPengajuan', $msg);
                }
            }
            $first = collect($messages)->flatten()->first();
            $this->errorBanner = is_string($first)
                ? "Pengajuan tidak disimpan: {$first}"
                : 'Validasi berkas pengajuan gagal. Pengajuan tidak disimpan.';
        } catch (NotAuthorizedException $e) {
            abort(403, $e->getMessage());
        } catch (RuleViolationException $e) {
            $this->errorBanner = $e->getMessage();
            $reasons = array_values(array_unique(array_filter(
                array_map(static fn ($r): string => $r->message, $e->reasons),
                static fn (string $msg): bool => $msg !== '' && $msg !== $e->getMessage(),
            )));
            $this->errorReasons = $reasons;
        }
    }

    public function render(SubmissionService $service): View
    {
        /** @var User $user */
        $user = Auth::user();

        if ($this->groupId === null) {
            return view('modul2-submissions::livewire.student-submission-page', [
                'hasGroup' => false,
            ]);
        }

        try {
            $context = $service->authorizeGroupContext($this->groupId, $user);
        } catch (ResourceNotFoundException) {
            abort(404);
        } catch (NotAuthorizedException $e) {
            abort(403, $e->getMessage());
        }

        $group = $context['summary'];
        $presenter = app(SchedulingStatusPresenter::class);

        if (SchedulingStatusPresenter::isSimulation($this->simulasi)) {
            return $this->renderSimulation($context, $presenter, $service);
        }

        $stages = $service->stagesForGroup($group);
        $activeStage = $service->activeStageForGroup($group);
        $selectedStage = $this->findStage($stages, $this->selectedStageId ?? $activeStage->id) ?? $activeStage;
        $this->selectedStageId = $selectedStage->id;

        $period = $service->periodForGroup($group);
        $submission = $selectedStage->isBackedByContract
            ? $service->findSubmission($group->id, $selectedStage->id)
            : null;

        $gate = $selectedStage->isActive() && $selectedStage->isBackedByContract
            ? $service->evaluateGate(
                $group->id,
                $selectedStage->id,
                $this->simulasi !== '' ? $this->simulasi : null,
            )
            : null;

        $documentRows = $selectedStage->isBackedByContract && ! $selectedStage->isLocked()
            ? $service->documentRows($group, $selectedStage->id, $context['actorId'])
            : [];

        $pratinjauRow = null;
        if ($this->pratinjauKey !== null) {
            foreach ($documentRows as $row) {
                if ($row->key === $this->pratinjauKey && $row->isUploaded()) {
                    $pratinjauRow = $row;
                    break;
                }
            }
        }

        [$bannerExaminer1, $bannerExaminer2] = $service->examinerPairForBanner($group);

        $history = $selectedStage->isBackedByContract
            ? $service->historyForStage($group->id, $selectedStage->id)
            : [];

        // M07: pengajuan tahap aktif yang sudah lolos approval akhir Koordinator TA masuk antrean penjadwalan.
        $jadwal = null;
        if ($submission !== null && $submission->status === SubmissionStatus::Approved && $selectedStage->isActive()) {
            $jadwal = $presenter->progressFor($group->id, $selectedStage->id);
            $history = $presenter->augmentHistory($history, $submission, $jadwal, $bannerExaminer1, $bannerExaminer2);
        }

        return view('modul2-submissions::livewire.student-submission-page', [
            'hasGroup' => true,
            'group' => $group,
            'period' => $period,
            'canSubmit' => $context['canSubmit'],
            'viewerRole' => $context['viewerRole'],
            'stages' => $stages,
            'activeStage' => $activeStage,
            'selectedStage' => $selectedStage,
            'submission' => $submission,
            'gate' => $gate,
            'documentRows' => $documentRows,
            'pratinjauRow' => $pratinjauRow,
            'history' => $history,
            'primarySupervisor' => $service->lecturerNameByRole($group, GroupRole::PrimarySupervisor),
            'secondarySupervisor' => $service->lecturerNameByRole($group, GroupRole::SecondarySupervisor),
            'bannerExaminer1' => $bannerExaminer1,
            'bannerExaminer2' => $bannerExaminer2,
            'jadwal' => $jadwal,
            'semesterLabel' => null,
        ]);
    }

    /**
     * Pratinjau status penjadwalan M07 dengan data contoh HTML v6 (hanya local/testing).
     *
     * @param  array{summary: GroupSummary, canSubmit: bool, viewerRole: string, actorId: int}  $context
     */
    private function renderSimulation(array $context, SchedulingStatusPresenter $presenter, SubmissionService $service): View
    {
        $group = $context['summary'];
        $stages = $presenter->simulationStages($this->tahap);
        $activeStage = $this->activeSimulationStage($presenter);
        $selectedStage = $this->findStage($stages, $this->selectedStageId ?? $activeStage->id) ?? $activeStage;
        $this->selectedStageId = $selectedStage->id;

        $jadwal = $presenter->simulationProgress($this->simulasi, $this->tahap);

        return view('modul2-submissions::livewire.student-submission-page', [
            'hasGroup' => true,
            'group' => $group,
            'period' => null,
            'canSubmit' => $context['canSubmit'],
            'viewerRole' => $context['viewerRole'],
            'stages' => $stages,
            'activeStage' => $activeStage,
            'selectedStage' => $selectedStage,
            'submission' => null,
            'gate' => null,
            'documentRows' => [],
            'pratinjauRow' => null,
            'history' => $selectedStage->isActive() ? $presenter->simulationHistory($this->tahap, $jadwal) : [],
            'primarySupervisor' => $service->lecturerNameByRole($group, GroupRole::PrimarySupervisor),
            'secondarySupervisor' => $service->lecturerNameByRole($group, GroupRole::SecondarySupervisor),
            'bannerExaminer1' => null,
            'bannerExaminer2' => null,
            'jadwal' => $selectedStage->isActive() ? $jadwal : null,
            'semesterLabel' => $presenter->simulationSemesterLabel($selectedStage),
        ]);
    }

    private function activeSimulationStage(SchedulingStatusPresenter $presenter): StageViewItem
    {
        foreach ($presenter->simulationStages($this->tahap) as $stage) {
            if ($stage->isActive()) {
                return $stage;
            }
        }

        return $presenter->simulationStages($this->tahap)[0];
    }

    /**
     * @return array<string, mixed>
     */
    private function uploadRules(): array
    {
        return [
            'berkasPengajuan' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'labelBerkas' => ['nullable', 'string', 'max:120'],
            'catatanPengajuan' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function uploadMessages(): array
    {
        return [
            'berkasPengajuan.file' => 'Berkas pengajuan tidak valid atau gagal diunggah.',
            'berkasPengajuan.mimes' => 'Format berkas pengajuan wajib berupa PDF (.pdf).',
            'berkasPengajuan.max' => 'Ukuran berkas pengajuan maksimal 10 MB.',
            'berkasPengajuan.uploaded' => 'Unggah berkas pengajuan gagal. Pastikan ukuran berkas maksimal 10 MB.',
            'labelBerkas.max' => 'Nama/keterangan berkas maksimal 120 karakter.',
            'catatanPengajuan.max' => 'Catatan pengajuan maksimal 2000 karakter.',
        ];
    }

    /**
     * @param  list<StageViewItem>  $stages
     */
    private function findStage(array $stages, int $stageId): ?StageViewItem
    {
        foreach ($stages as $stage) {
            if ($stage->id === $stageId) {
                return $stage;
            }
        }

        return null;
    }

    private function clearFeedback(): void
    {
        $this->successBanner = null;
        $this->errorBanner = null;
        $this->errorReasons = [];
    }
}
