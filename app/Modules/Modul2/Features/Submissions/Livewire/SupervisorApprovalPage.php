<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Submissions\Livewire;

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Fakes\SampleData;
use App\Models\User;
use App\Modules\Modul2\Features\Submissions\Data\StageViewItem;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Komponen Livewire halaman Persetujuan Pembimbing 1 (F06.3, F06.5, F06.6 — PageDsnPersetujuan).
 */
final class SupervisorApprovalPage extends Component
{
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
            }
        }

        if (! in_array($this->activeTab, ['siap', 'revisi', 'artefak'], true)) {
            $this->activeTab = 'siap';
        }

        $stages = $service->supervisorStages($user);
        if ($this->selectedStageId === 0 || $this->findUnlockedStage($stages, $this->selectedStageId) === null) {
            $defaultStageId = $stages[0]->id ?? SampleData::STAGE_SEMPRO;
            foreach ($stages as $stg) {
                if (! $stg->isLocked() && $service->supervisorPendingCount($user, $stg->id) > 0) {
                    $defaultStageId = $stg->id;
                    break;
                }
            }
            $this->selectedStageId = $defaultStageId;
        }

        if ($this->detailGroupId !== null) {
            try {
                $service->authorizePrimarySupervisorForGroup($this->detailGroupId, $user);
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

        $stages = $service->supervisorStages($user);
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

    public function kembaliKeDaftar(): void
    {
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
        $item = $service->supervisorDetailItem($user, $this->detailGroupId, $this->selectedStageId);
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
        $item = $service->supervisorDetailItem($user, $this->detailGroupId, $this->selectedStageId);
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
        $item = $service->supervisorDetailItem($user, $this->detailGroupId, $this->selectedStageId);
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

        if ($service->findSupervisorDecision($user, $decisionId) !== null) {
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
            $stages = $service->supervisorStages($user);
        } catch (NotAuthorizedException $e) {
            abort(403, $e->getMessage());
        }

        $selectedStage = $this->findUnlockedStage($stages, $this->selectedStageId) ?? $stages[0];
        $this->selectedStageId = $selectedStage->id;

        $pendingCountsByStage = [];
        foreach ($stages as $stg) {
            $pendingCountsByStage[$stg->id] = $service->supervisorPendingCount($user, $stg->id);
        }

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

        $tinjauDecision = $this->tinjauRiwayatId !== null
            ? $service->findSupervisorDecision($user, $this->tinjauRiwayatId)
            : null;

        return view('modul2-submissions::livewire.supervisor-approval-page', [
            'stages' => $stages,
            'selectedStage' => $selectedStage,
            'pendingCountsByStage' => $pendingCountsByStage,
            'siapQueueCount' => $pendingCountsByStage[$selectedStage->id] ?? 0,
            'queueItems' => $queueItems,
            'historyItems' => $historyItems,
            'detailItem' => $detailItem,
            'pratinjauFile' => $pratinjauFile,
            'tinjauDecision' => $tinjauDecision,
        ]);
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
