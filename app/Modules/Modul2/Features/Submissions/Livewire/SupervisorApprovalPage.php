<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Submissions\Livewire;

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Fakes\SampleData;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Models\User;
use App\Modules\Modul2\Features\Graduation\Data\ArtifactReviewDecision;
use App\Modules\Modul2\Features\Graduation\Data\ArtifactReviewItem;
use App\Modules\Modul2\Features\Graduation\Services\ArtifactSamples;
use App\Modules\Modul2\Features\Graduation\Services\SupervisorArtifactReview;
use App\Modules\Modul2\Features\Revisions\Services\RevisionWorkspace;
use App\Modules\Modul2\Features\Submissions\Data\StageViewItem;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;
use Throwable;

/**
 * Komponen Livewire halaman Persetujuan Pembimbing 1 (F06.3, F06.5, F06.6 — PageDsnPersetujuan) beserta
 * sub-tab Artefak Akhir pada tab Sidang TA-II (F11.2, SupervisorArtifactReview).
 *
 * ?simulasi= (hanya local/testing): kosong | antrean | detail untuk Layak/Siap Maju, serta
 * artefak | artefak-detail | artefak-setuju | artefak-kembalikan untuk Artefak Akhir.
 */
final class SupervisorApprovalPage extends Component
{
    public const ARTIFACT_SIMULATIONS = ['artefak', 'artefak-detail', 'artefak-setuju', 'artefak-kembalikan'];

    /** Contoh catatan pada ?simulasi=artefak-kembalikan (Figma: modal "Kembalikan artefak?"). */
    public const ARTIFACT_SAMPLE_NOTE = 'Laporan final belum memuat lembar pengesahan bertanda tangan.';

    #[Url(as: 'tahap', except: 0)]
    public int $selectedStageId = 0;

    #[Url(as: 'tab', except: 'siap')]
    public string $activeTab = 'siap';

    #[Url(as: 'kelompok', except: null)]
    public ?int $detailGroupId = null;

    #[Url(as: 'simulasi', except: '')]
    public string $simulasi = '';

    /** @var array<string, string> */
    public array $tandaBerkas = [];

    public ?string $modalKeputusan = null;

    public string $catatanPenolakan = '';

    public ?string $pratinjauBerkasKey = null;

    public ?string $tinjauRiwayatId = null;

    public ?string $pesanGalat = null;

    public ?string $pesanSukses = null;

    /** Memo per permintaan untuk hitungan artefak (tidak diserialisasi Livewire). */
    private ?int $artifactPendingMemo = null;

    /** @var list<ArtifactReviewDecision>|null */
    private ?array $artifactHistoryMemo = null;

    /** @var list<array<string, mixed>>|null Revisi kelompok yang dinilai dosen ini (temuan demo 26). */
    private ?array $revisionRowsMemo = null;

    public function mount(SubmissionService $service): void
    {
        /** @var User $user */
        $user = Auth::user();

        try {
            $service->authorizeLecturer($user);
        } catch (NotAuthorizedException $e) {
            abort(403, $e->getMessage());
        }

        if (app()->environment(['local', 'testing']) && $this->simulasi !== '') {
            $scenario = strtolower(trim($this->simulasi));
            if ($scenario === 'kosong') {
                $service->clearDemoState();
                $this->detailGroupId = null;
            } elseif ($scenario === 'antrean') {
                $seeded = $service->ensureDemoSupervisorQueue($user);
                if ($seeded !== null) {
                    $this->selectedStageId = $seeded->stageId;
                }
                $this->detailGroupId = null;
            } elseif ($scenario === 'detail') {
                $seeded = $service->ensureDemoSupervisorQueue($user);
                if ($seeded !== null) {
                    $this->selectedStageId = $seeded->stageId;
                    $this->detailGroupId = $seeded->groupId;
                    $this->activeTab = 'siap';
                }
            } elseif (in_array($scenario, self::ARTIFACT_SIMULATIONS, true)) {
                $this->simulateArtifacts($scenario, $user, $service);
            }
        }

        if (! in_array($this->activeTab, ['siap', 'revisi', 'artefak'], true)) {
            $this->activeTab = 'siap';
        }

        $stages = $this->stagesFor($user, $service);
        if ($this->selectedStageId === 0 || $this->findUnlockedStage($stages, $this->selectedStageId) === null) {
            $defaultStageId = $stages[0]->id ?? SampleData::STAGE_SEMPRO;
            foreach ($stages as $stg) {
                if (! $stg->isLocked() && $this->stagePendingCount($user, $service, $stages, $stg->id) > 0) {
                    $defaultStageId = $stg->id;
                    break;
                }
            }
            $this->selectedStageId = $defaultStageId;
        }

        if ($this->detailGroupId !== null) {
            try {
                if ($this->activeTab === 'artefak') {
                    $this->artifactReview()->authorize($user, $this->detailGroupId);
                } else {
                    $service->authorizePrimarySupervisorForGroup($this->detailGroupId, $user);
                }
            } catch (ResourceNotFoundException) {
                abort(404);
            } catch (NotAuthorizedException $e) {
                abort(403, $e->getMessage());
            }
        }
    }

    public function pilihTahap(int $stageId, SubmissionService $service): void
    {
        /** @var User $user */
        $user = Auth::user();

        $stages = $this->stagesFor($user, $service);
        $target = $this->findUnlockedStage($stages, $stageId);
        if ($target === null) {
            return;
        }

        $this->selectedStageId = $target->id;
        $this->kembaliKeDaftar();
    }

    public function pilihSubTab(string $tab): void
    {
        if (! in_array($tab, ['siap', 'revisi', 'artefak'], true)) {
            return;
        }

        $this->activeTab = $tab;
        $this->kembaliKeDaftar();
    }

    public function bukaDetail(int $groupId, int $stageId, SubmissionService $service): void
    {
        /** @var User $user */
        $user = Auth::user();

        try {
            $service->authorizePrimarySupervisorForGroup($groupId, $user);
        } catch (ResourceNotFoundException) {
            abort(404);
        } catch (NotAuthorizedException $e) {
            abort(403, $e->getMessage());
        }

        $this->selectedStageId = $stageId;
        $this->activeTab = 'siap';
        $this->detailGroupId = $groupId;
        $this->tandaBerkas = [];
        $this->modalKeputusan = null;
        $this->catatanPenolakan = '';
        $this->pratinjauBerkasKey = null;
        $this->tinjauRiwayatId = null;
        $this->pesanGalat = null;
        $this->resetValidation();
    }

    /** Sub-tab Artefak Akhir: buka "Pratinjau" berkas artefak akhir kelompok (F11.2). */
    public function bukaDetailArtefak(int $groupId): void
    {
        /** @var User $user */
        $user = Auth::user();

        try {
            $this->artifactReview()->authorize($user, $groupId);
        } catch (ResourceNotFoundException) {
            abort(404);
        } catch (NotAuthorizedException $e) {
            abort(403, $e->getMessage());
        }

        $this->activeTab = 'artefak';
        $this->kembaliKeDaftar();
        $this->pesanSukses = null;
        $this->tinjauRiwayatId = null;
        $this->detailGroupId = $groupId;
    }

    public function kembaliKeDaftar(): void
    {
        $this->pesanSukses = null;
        $this->detailGroupId = null;
        $this->tandaBerkas = [];
        $this->modalKeputusan = null;
        $this->catatanPenolakan = '';
        $this->pratinjauBerkasKey = null;
        $this->pesanGalat = null;
        $this->resetValidation();
    }

    public function tandaiBerkas(string $fileKey, string $keputusan): void
    {
        if (! in_array($keputusan, ['setujui', 'tolak'], true)) {
            return;
        }

        $this->pesanGalat = null;
        $this->tandaBerkas[$fileKey] = $keputusan;
    }

    public function tandaiSemuaSetujui(SubmissionService $service): void
    {
        if ($this->detailGroupId === null) {
            return;
        }

        /** @var User $user */
        $user = Auth::user();
        $item = $this->activeTab === 'artefak'
            ? $this->artifactDetail($user)
            : $service->supervisorDetailItem($user, $this->detailGroupId, $this->selectedStageId);
        if ($item === null) {
            return;
        }

        $marks = [];
        foreach ($item->files as $file) {
            $marks[$file->key] = 'setujui';
        }

        $this->tandaBerkas = $marks;
        $this->pesanGalat = null;
    }

    public function bukaPratinjauBerkas(string $fileKey): void
    {
        $this->pratinjauBerkasKey = $fileKey;
    }

    public function tutupPratinjauBerkas(): void
    {
        $this->pratinjauBerkasKey = null;
    }

    public function bukaModalSetujui(SubmissionService $service): void
    {
        if ($this->detailGroupId === null) {
            return;
        }

        /** @var User $user */
        $user = Auth::user();
        $item = $this->activeTab === 'artefak'
            ? $this->artifactDetail($user)
            : $service->supervisorDetailItem($user, $this->detailGroupId, $this->selectedStageId);
        if ($item === null) {
            return;
        }

        foreach ($item->files as $file) {
            if (($this->tandaBerkas[$file->key] ?? null) !== 'setujui') {
                return;
            }
        }

        $this->resetValidation();
        $this->modalKeputusan = 'setujui';
    }

    public function bukaModalTolak(SubmissionService $service): void
    {
        if ($this->detailGroupId === null) {
            return;
        }

        /** @var User $user */
        $user = Auth::user();
        $item = $this->activeTab === 'artefak'
            ? $this->artifactDetail($user)
            : $service->supervisorDetailItem($user, $this->detailGroupId, $this->selectedStageId);
        if ($item === null) {
            return;
        }

        $hasRejectedFile = false;
        foreach ($item->files as $file) {
            if (($this->tandaBerkas[$file->key] ?? null) === 'tolak') {
                $hasRejectedFile = true;
                break;
            }
        }

        if (! $hasRejectedFile) {
            return;
        }

        $this->resetValidation();
        $this->modalKeputusan = 'tolak';
    }

    public function tutupModalKeputusan(): void
    {
        $this->modalKeputusan = null;
        $this->resetValidation();
    }

    public function konfirmasiSetujui(SubmissionService $service): void
    {
        if ($this->detailGroupId === null) {
            return;
        }

        /** @var User $user */
        $user = Auth::user();

        if ($this->activeTab === 'artefak') {
            $this->approveArtifacts($user);

            return;
        }

        try {
            $service->approveBySupervisor(
                groupId: $this->detailGroupId,
                stageId: $this->selectedStageId,
                user: $user,
                fileMarks: $this->tandaBerkas,
            );

            $this->simulasi = '';
            $this->kembaliKeDaftar();
        } catch (NotAuthorizedException $e) {
            abort(403, $e->getMessage());
        } catch (ValidationException $e) {
            $first = collect($e->errors())->flatten()->first();
            $this->pesanGalat = is_string($first) ? $first : 'Periksa kembali tanda berkas pengajuan.';
            $this->modalKeputusan = null;
        } catch (RuleViolationException $e) {
            $this->pesanGalat = $e->getMessage();
            $this->modalKeputusan = null;
        }
    }

    public function konfirmasiTolak(SubmissionService $service): void
    {
        if ($this->detailGroupId === null) {
            return;
        }

        $cleanNote = trim($this->catatanPenolakan);
        if ($cleanNote === '') {
            $this->addError('catatanPenolakan', 'Catatan untuk mahasiswa wajib diisi.');

            return;
        }

        /** @var User $user */
        $user = Auth::user();

        if ($this->activeTab === 'artefak') {
            $this->returnArtifacts($user, $cleanNote);

            return;
        }

        try {
            $service->rejectBySupervisor(
                groupId: $this->detailGroupId,
                stageId: $this->selectedStageId,
                user: $user,
                note: $cleanNote,
                fileMarks: $this->tandaBerkas,
            );

            $this->simulasi = '';
            $this->kembaliKeDaftar();
        } catch (NotAuthorizedException $e) {
            abort(403, $e->getMessage());
        } catch (ValidationException $e) {
            $first = collect($e->errors())->flatten()->first();
            $this->addError(
                'catatanPenolakan',
                is_string($first) ? $first : 'Catatan untuk mahasiswa wajib diisi.',
            );
        } catch (RuleViolationException $e) {
            $this->pesanGalat = $e->getMessage();
            $this->modalKeputusan = null;
        }
    }

    public function bukaTinjauRiwayat(string $decisionId, SubmissionService $service): void
    {
        /** @var User $user */
        $user = Auth::user();

        $found = $this->activeTab === 'artefak'
            ? $this->artifactReview()->findDecision($user, $decisionId) !== null
            : $service->findSupervisorDecision($user, $decisionId) !== null;

        if ($found) {
            $this->tinjauRiwayatId = $decisionId;
        }
    }

    public function tutupTinjauRiwayat(): void
    {
        $this->tinjauRiwayatId = null;
    }

    public function render(SubmissionService $service): View
    {
        /** @var User $user */
        $user = Auth::user();

        try {
            $stages = $this->stagesFor($user, $service);
        } catch (NotAuthorizedException $e) {
            abort(403, $e->getMessage());
        }

        $selectedStage = $this->findUnlockedStage($stages, $this->selectedStageId) ?? $stages[0];
        $this->selectedStageId = $selectedStage->id;

        $pendingCountsByStage = [];
        foreach ($stages as $stg) {
            $pendingCountsByStage[$stg->id] = $this->stagePendingCount($user, $service, $stages, $stg->id);
        }

        $artifactStageId = self::artifactStageId($stages);
        $artifactQueueCount = $artifactStageId !== null ? $this->artifactPendingCount($user) : 0;
        $isArtifactView = $this->activeTab === 'artefak' && $selectedStage->id === $artifactStageId;

        $queueItems = $this->activeTab === 'siap'
            ? $service->supervisorQueueForStage($user, $selectedStage->id)
            : [];

        $historyItems = $this->activeTab === 'siap'
            ? $service->supervisorHistoryForStage($user, $selectedStage->id)
            : [];

        $detailItem = null;
        if ($this->detailGroupId !== null && $this->activeTab === 'siap') {
            try {
                $detailItem = $service->supervisorDetailItem($user, $this->detailGroupId, $selectedStage->id);
            } catch (ResourceNotFoundException) {
                abort(404);
            } catch (NotAuthorizedException $e) {
                abort(403, $e->getMessage());
            }
        }

        $pratinjauFile = null;
        if ($this->pratinjauBerkasKey !== null) {
            $sourceFiles = $detailItem?->files ?? [];
            if ($sourceFiles === [] && $this->tinjauRiwayatId !== null) {
                $sourceFiles = $service->findSupervisorDecision($user, $this->tinjauRiwayatId)?->files ?? [];
            }

            foreach ($sourceFiles as $file) {
                if ($file->key === $this->pratinjauBerkasKey) {
                    $pratinjauFile = $file;
                    break;
                }
            }
        }

        $tinjauDecision = $this->tinjauRiwayatId !== null && $this->activeTab !== 'artefak'
            ? $service->findSupervisorDecision($user, $this->tinjauRiwayatId)
            : null;

        $artifactQueue = [];
        $artifactHistory = [];
        $artifactDetail = null;
        $artifactTinjau = null;
        $artifactViewUrls = [];
        if ($isArtifactView) {
            $review = $this->artifactReview();
            try {
                if ($this->detailGroupId === null) {
                    $artifactQueue = $review->queueFor($user);
                    $artifactHistory = $this->artifactHistory($user);
                } else {
                    $artifactDetail = $review->detailFor($user, $this->detailGroupId);
                }
            } catch (ResourceNotFoundException) {
                abort(404);
            } catch (NotAuthorizedException $e) {
                abort(403, $e->getMessage());
            }

            if ($this->tinjauRiwayatId !== null) {
                $artifactTinjau = $review->findDecision($user, $this->tinjauRiwayatId);
            }

            foreach ([...($artifactDetail?->files ?? []), ...($artifactTinjau?->files ?? [])] as $file) {
                $artifactViewUrls[$file->key] = $review->viewUrl($file, $user);
            }
        }

        $revisiTahap = array_values(array_filter(
            $this->revisionRows($user),
            static fn (array $row): bool => self::tahapSama($row, $selectedStage),
        ));
        $gate = app(GroupAccessGate::class);
        $revisiTahap = array_map(static fn (array $row): array => $row + ['group' => $gate->summary($row['revision']->ta_group_id)], $revisiTahap);

        return view('modul2-submissions::livewire.supervisor-approval-page', [
            'revisiMenunggu' => array_values(array_filter($revisiTahap, static fn (array $r): bool => $r['menunggu'])),
            'revisiRiwayat' => array_values(array_filter($revisiTahap, static fn (array $r): bool => ! $r['menunggu'])),
            'revisiQueueCount' => count(array_filter($revisiTahap, static fn (array $r): bool => $r['menunggu'])),
            'stages' => $stages,
            'selectedStage' => $selectedStage,
            'pendingCountsByStage' => $pendingCountsByStage,
            'siapQueueCount' => $service->supervisorPendingCount($user, $selectedStage->id),
            'artifactQueueCount' => $artifactQueueCount,
            'isArtifactView' => $isArtifactView,
            'artifactQueue' => $artifactQueue,
            'artifactHistory' => $artifactHistory,
            'artifactDetail' => $artifactDetail,
            'artifactTinjau' => $artifactTinjau,
            'artifactViewUrls' => $artifactViewUrls,
            'queueItems' => $queueItems,
            'historyItems' => $historyItems,
            'detailItem' => $detailItem,
            'pratinjauFile' => $pratinjauFile,
            'tinjauDecision' => $tinjauDecision,
        ]);
    }

    /** Setujui artefak akhir (modal "Setujui artefak akhir?" › Ya, kirim). */
    private function approveArtifacts(User $user): void
    {
        $groupId = (int) $this->detailGroupId;

        try {
            $this->artifactReview()->approve($user, $groupId, $this->tandaBerkas);
        } catch (NotAuthorizedException $e) {
            abort(403, $e->getMessage());
        } catch (ResourceNotFoundException) {
            abort(404);
        } catch (RuleViolationException $e) {
            $this->pesanGalat = $e->reasons[0]->message ?? $e->getMessage();
            $this->modalKeputusan = null;

            return;
        }

        $this->simulasi = '';
        $this->kembaliKeDaftar();
        $this->pesanSukses = 'Artefak akhir disetujui dan diteruskan ke BAAF untuk verifikasi.';
    }

    /** Kembalikan artefak akhir bercatatan (modal "Kembalikan artefak?" › Kembalikan). */
    private function returnArtifacts(User $user, string $note): void
    {
        $groupId = (int) $this->detailGroupId;

        try {
            $this->artifactReview()->returnForFix($user, $groupId, $this->tandaBerkas, $note);
        } catch (NotAuthorizedException $e) {
            abort(403, $e->getMessage());
        } catch (ResourceNotFoundException) {
            abort(404);
        } catch (RuleViolationException $e) {
            $reason = $e->reasons[0] ?? null;
            if ($reason?->code === 'note_required') {
                $this->addError('catatanPenolakan', $reason->message);

                return;
            }
            $this->pesanGalat = $reason->message ?? $e->getMessage();
            $this->modalKeputusan = null;

            return;
        }

        $this->simulasi = '';
        $this->kembaliKeDaftar();
        $this->pesanSukses = 'Artefak akhir dikembalikan ke mahasiswa untuk diperbaiki.';
    }

    /** ?simulasi=artefak… (local/testing): siapkan TAIF-1 menunggu persetujuan artefak beserta keadaan Figma. */
    private function simulateArtifacts(string $scenario, User $user, SubmissionService $service): void
    {
        if (! ArtifactSamples::allowed()) {
            return;
        }

        try {
            $groupId = $this->artifactReview()->seedDemo($user);
        } catch (Throwable $e) {
            report($e);
            $groupId = null;
        }

        if ($groupId === null) {
            return;
        }

        $this->artifactPendingMemo = null;
        $this->artifactHistoryMemo = null;
        $this->activeTab = 'artefak';
        $this->selectedStageId = self::artifactStageId($this->stagesFor($user, $service)) ?? $this->selectedStageId;
        $this->detailGroupId = $scenario === 'artefak' ? null : $groupId;
        $this->tandaBerkas = [];
        $this->modalKeputusan = null;
        $this->catatanPenolakan = '';

        if (! in_array($scenario, ['artefak-setuju', 'artefak-kembalikan'], true)) {
            return;
        }

        $files = $this->artifactReview()->detailFor($user, $groupId)?->files ?? [];
        foreach ($files as $i => $file) {
            $this->tandaBerkas[$file->key] = $scenario === 'artefak-kembalikan' && $i === 0 ? 'tolak' : 'setujui';
        }

        $this->modalKeputusan = $scenario === 'artefak-setuju' ? 'setujui' : 'tolak';
        $this->catatanPenolakan = $scenario === 'artefak-kembalikan' ? self::ARTIFACT_SAMPLE_NOTE : '';
    }

    private function artifactReview(): SupervisorArtifactReview
    {
        return app(SupervisorArtifactReview::class);
    }

    private function artifactDetail(User $user): ?ArtifactReviewItem
    {
        try {
            return $this->artifactReview()->detailFor($user, (int) $this->detailGroupId);
        } catch (ResourceNotFoundException) {
            abort(404);
        } catch (NotAuthorizedException $e) {
            abort(403, $e->getMessage());
        }
    }

    private function artifactPendingCount(User $user): int
    {
        return $this->artifactPendingMemo ??= $this->artifactReview()->pendingCountFor($user);
    }

    /** @return list<ArtifactReviewDecision> */
    private function artifactHistory(User $user): array
    {
        if ($this->artifactHistoryMemo === null) {
            try {
                $this->artifactHistoryMemo = $this->artifactReview()->historyFor($user);
            } catch (Throwable) {
                $this->artifactHistoryMemo = [];
            }
        }

        return $this->artifactHistoryMemo;
    }

    /**
     * Tahapan tab dengan Sidang TA-II dibuka bila ada artefak akhir yang menunggu atau pernah diproses dosen.
     *
     * @return list<StageViewItem>
     */
    private function stagesFor(User $user, SubmissionService $service): array
    {
        // Tahap konfigurasi "Artefak Akhir" (checklist M11) tampil sebagai sub-tab, bukan tab kegiatan asesmen.
        $all = $service->supervisorStages($user);
        $stages = array_values(array_filter($all, static fn (StageViewItem $s): bool => mb_strtolower(trim($s->name)) !== 'artefak akhir')) ?: $all;
        $artifactStageId = self::artifactStageId($stages);
        $bukaArtefak = $artifactStageId !== null && ($this->artifactPendingCount($user) > 0 || $this->artifactHistory($user) !== []);
        // Temuan demo 26: tahap yang memiliki revisi untuk dosen ini ikut terbuka; tahap lain tetap terkunci.
        $revisi = $this->revisionRows($user);
        $punyaRevisi = static fn (StageViewItem $stg): bool => array_filter($revisi, static fn (array $r): bool => self::tahapSama($r, $stg)) !== [];

        return array_map(static fn (StageViewItem $stg): StageViewItem => $stg->isLocked()
            && (($bukaArtefak && $stg->id === $artifactStageId) || $punyaRevisi($stg))
            ? new StageViewItem($stg->id, $stg->name, $stg->order, $stg->phaseCode, $stg->phaseLabel, 'active', $stg->isBackedByContract, $stg->approvalChain)
            : $stg, $stages);
    }

    /** Baris revisi milik tab tahap ini: id tahap sama, atau nama tahap sama (tahap contoh vs tahap basis data). */
    private static function tahapSama(array $row, StageViewItem $stage): bool
    {
        return $row['stageId'] === $stage->id
            || mb_strtolower(trim((string) $row['stageName'])) === mb_strtolower(trim($stage->name));
    }

    /** @return list<array<string, mixed>> */
    private function revisionRows(User $user): array
    {
        if ($this->revisionRowsMemo === null) {
            try {
                $this->revisionRowsMemo = config('modul1.contracts') === 'fake' ? [] : app(RevisionWorkspace::class)->lecturerRows($user->id);
            } catch (Throwable) {
                $this->revisionRowsMemo = [];
            }
        }

        return $this->revisionRowsMemo;
    }

    /**
     * Lencana tab tahap: pengajuan Layak/Siap Maju ditambah antrean artefak akhir pada tab Sidang TA-II.
     *
     * @param  list<StageViewItem>  $stages
     */
    private function stagePendingCount(User $user, SubmissionService $service, array $stages, int $stageId): int
    {
        $count = $service->supervisorPendingCount($user, $stageId)
            + count(array_filter($this->revisionRows($user), static fn (array $r): bool => $r['menunggu']
                && ($r['stageId'] === $stageId || (($stg = collect($stages)->firstWhere('id', $stageId)) !== null && self::tahapSama($r, $stg)))));

        return $stageId === self::artifactStageId($stages) ? $count + $this->artifactPendingCount($user) : $count;
    }

    /**
     * Tab tempat sub-tab Artefak Akhir aktif: Sidang TA-II (menurut nama, lalu id contoh, lalu tahap TA-II terakhir).
     *
     * @param  list<StageViewItem>  $stages
     */
    public static function artifactStageId(array $stages): ?int
    {
        foreach ($stages as $stage) {
            if (mb_strtolower(trim($stage->name)) === 'sidang ta-ii') {
                return $stage->id;
            }
        }

        foreach ($stages as $stage) {
            if ($stage->id === SampleData::STAGE_SIDANG) {
                return $stage->id;
            }
        }

        $candidates = array_filter($stages, static fn (StageViewItem $s): bool => $s->phaseCode === 'ta_2'
            && mb_strtolower(trim($s->name)) !== 'artefak akhir');
        usort($candidates, static fn (StageViewItem $a, StageViewItem $b): int => $b->order <=> $a->order);

        return $candidates[0]->id ?? null;
    }

    /**
     * @param  list<StageViewItem>  $stages
     */
    private function findUnlockedStage(array $stages, int $stageId): ?StageViewItem
    {
        foreach ($stages as $stage) {
            if ($stage->id === $stageId && ! $stage->isLocked()) {
                return $stage;
            }
        }

        return null;
    }
}
