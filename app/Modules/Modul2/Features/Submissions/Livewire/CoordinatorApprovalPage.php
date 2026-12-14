<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Submissions\Livewire;

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Models\User;
use App\Modules\Modul2\Features\Submissions\Data\CoordinatorQueueItem;
use App\Modules\Modul2\Features\Submissions\Services\CoordinatorApprovalService;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Komponen Livewire halaman Approval Pengajuan Koordinator TA (F06.4 — PageKoorApproval).
 */
final class CoordinatorApprovalPage extends Component
{
    #[Url(as: 'tahap', except: 'sempro')]
    public string $tab = 'sempro';

    #[Url(as: 'kelompok', except: null)]
    public ?int $detailGroupId = null;

    #[Url(as: 'kegiatan', except: null)]
    public ?int $detailStageId = null;

    #[Url(as: 'simulasi', except: '')]
    public string $simulasi = '';

    /** @var array<string, string> kunci berkas => 'lengkap' | 'tidak_lengkap' */
    public array $tandaBerkas = [];

    public ?string $modalKeputusan = null;

    public string $catatanPenolakan = '';

    public ?string $pratinjauBerkasKey = null;

    public ?string $tinjauRiwayatId = null;

    public ?string $pesanGalat = null;

    public ?string $pesanSukses = null;

    public function mount(CoordinatorApprovalService $service): void
    {
        $user = $this->user();

        try {
            $service->authorizeCoordinator($user);
        } catch (NotAuthorizedException $e) {
            abort(403, $e->getMessage());
        }

        if (! array_key_exists($this->tab, CoordinatorApprovalService::TABS)) {
            $this->tab = 'sempro';
        }

        if (app()->environment(['local', 'testing']) && $this->simulasi !== '') {
            $this->applySimulation($service, $user, strtolower(trim($this->simulasi)));
        }

        if ($this->detailGroupId !== null) {
            $this->authorizeDetail($service, $this->detailGroupId);
        }
    }

    public function pilihTab(string $tab): void
    {
        if (! array_key_exists($tab, CoordinatorApprovalService::TABS)) {
            return;
        }

        $this->tab = $tab;
        $this->pesanSukses = null;
        $this->kembaliKeDaftar();
    }

    public function bukaDetail(int $groupId, int $stageId, CoordinatorApprovalService $service): void
    {
        $this->authorizeDetail($service, $groupId);

        $this->resetDetailState();
        $this->pesanSukses = null;
        $this->detailGroupId = $groupId;
        $this->detailStageId = $stageId;
    }

    public function kembaliKeDaftar(): void
    {
        $this->resetDetailState();
        $this->detailGroupId = null;
        $this->detailStageId = null;
    }

    public function tandaiBerkas(string $fileKey, string $keputusan): void
    {
        if (! in_array($keputusan, [CoordinatorApprovalService::MARK_COMPLETE, CoordinatorApprovalService::MARK_INCOMPLETE], true)) {
            return;
        }

        $this->pesanGalat = null;
        $this->tandaBerkas[$fileKey] = $keputusan;
    }

    public function tandaiSemuaLengkap(CoordinatorApprovalService $service): void
    {
        $item = $this->currentDetail($service);
        if ($item === null) {
            return;
        }

        $marks = [];
        foreach ($item->detail->files as $file) {
            $marks[$file->key] = CoordinatorApprovalService::MARK_COMPLETE;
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

    public function bukaModalSetujui(CoordinatorApprovalService $service): void
    {
        $item = $this->currentDetail($service);
        if ($item === null) {
            return;
        }

        foreach ($item->detail->files as $file) {
            if (($this->tandaBerkas[$file->key] ?? null) !== CoordinatorApprovalService::MARK_COMPLETE) {
                return;
            }
        }

        $this->resetValidation();
        $this->modalKeputusan = 'setujui';
    }

    public function bukaModalTolak(CoordinatorApprovalService $service): void
    {
        $item = $this->currentDetail($service);
        if ($item === null || $this->incompleteLabels($item) === []) {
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

    public function konfirmasiSetujui(CoordinatorApprovalService $service): void
    {
        if ($this->detailGroupId === null || $this->detailStageId === null) {
            return;
        }

        try {
            $record = $service->approve($this->user(), $this->detailGroupId, $this->detailStageId, $this->tandaBerkas);
            $this->finishDecision($service, $record->groupId, 'disetujui');
        } catch (NotAuthorizedException $e) {
            abort(403, $e->getMessage());
        } catch (ResourceNotFoundException) {
            abort(404);
        } catch (ValidationException $e) {
            $this->pesanGalat = $this->firstError($e, 'Periksa kembali tanda berkas pengajuan.');
            $this->modalKeputusan = null;
        } catch (RuleViolationException $e) {
            $this->pesanGalat = $e->getMessage();
            $this->modalKeputusan = null;
        }
    }

    public function konfirmasiTolak(CoordinatorApprovalService $service): void
    {
        if ($this->detailGroupId === null || $this->detailStageId === null) {
            return;
        }

        $note = trim($this->catatanPenolakan);
        if ($note === '') {
            $this->addError('catatanPenolakan', 'Catatan untuk mahasiswa wajib diisi.');

            return;
        }

        try {
            $record = $service->reject($this->user(), $this->detailGroupId, $this->detailStageId, $note, $this->tandaBerkas);
            $this->finishDecision($service, $record->groupId, 'dikembalikan ke mahasiswa');
        } catch (NotAuthorizedException $e) {
            abort(403, $e->getMessage());
        } catch (ResourceNotFoundException) {
            abort(404);
        } catch (ValidationException $e) {
            $this->addError('catatanPenolakan', $this->firstError($e, 'Catatan untuk mahasiswa wajib diisi.'));
        } catch (RuleViolationException $e) {
            $this->pesanGalat = $e->getMessage();
            $this->modalKeputusan = null;
        }
    }

    public function bukaTinjauRiwayat(string $decisionId, CoordinatorApprovalService $service): void
    {
        if ($service->findDecision($this->user(), $decisionId) !== null) {
            $this->tinjauRiwayatId = $decisionId;
        }
    }

    public function tutupTinjauRiwayat(): void
    {
        $this->tinjauRiwayatId = null;
        $this->pratinjauBerkasKey = null;
    }

    public function render(CoordinatorApprovalService $service): View
    {
        $user = $this->user();

        try {
            $pending = $service->pendingItems($user);
        } catch (NotAuthorizedException $e) {
            abort(403, $e->getMessage());
        }

        $detailItem = $this->detailGroupId !== null ? $this->currentDetail($service) : null;
        $tinjauDecision = $this->tinjauRiwayatId !== null ? $service->findDecision($user, $this->tinjauRiwayatId) : null;

        $pratinjauFile = null;
        if ($this->pratinjauBerkasKey !== null) {
            $files = $tinjauDecision?->files ?? $detailItem?->detail->files ?? [];
            foreach ($files as $file) {
                if ($file->key === $this->pratinjauBerkasKey) {
                    $pratinjauFile = $file;
                    break;
                }
            }
        }

        return view('modul2-submissions::livewire.coordinator-approval-page', [
            'tabs' => CoordinatorApprovalService::TABS,
            'tabName' => CoordinatorApprovalService::TABS[$this->tab],
            'countsByTab' => $service->countsByTab($pending),
            'queueItems' => array_values(array_filter($pending, fn (CoordinatorQueueItem $i): bool => $i->tab === $this->tab)),
            'historyItems' => $service->historyForTab($user, $this->tab),
            'detailItem' => $detailItem,
            'incompleteLabels' => $detailItem !== null ? $this->incompleteLabels($detailItem) : [],
            'pratinjauFile' => $pratinjauFile,
            'pratinjauContext' => $tinjauDecision ?? $detailItem?->detail,
            'tinjauDecision' => $tinjauDecision,
        ]);
    }

    private function applySimulation(CoordinatorApprovalService $service, User $user, string $scenario): void
    {
        if ($scenario === 'kosong') {
            app(SubmissionService::class)->clearDemoState();
            $this->detailGroupId = null;
            $this->detailStageId = null;

            return;
        }

        if (! in_array($scenario, ['antrean', 'detail'], true)) {
            return;
        }

        $seeded = $service->ensureDemoQueue($user);
        $first = $seeded[0] ?? null;
        if ($first === null) {
            return;
        }

        $this->tab = $first->tab;
        $this->detailGroupId = $scenario === 'detail' ? $first->detail->groupId : null;
        $this->detailStageId = $scenario === 'detail' ? $first->detail->stageId : null;
    }

    private function authorizeDetail(CoordinatorApprovalService $service, int $groupId): void
    {
        try {
            $service->authorizeGroup($this->user(), $groupId);
        } catch (ResourceNotFoundException) {
            abort(404);
        } catch (NotAuthorizedException $e) {
            abort(403, $e->getMessage());
        }
    }

    private function currentDetail(CoordinatorApprovalService $service): ?CoordinatorQueueItem
    {
        if ($this->detailGroupId === null || $this->detailStageId === null) {
            return null;
        }

        try {
            return $service->detailItem($this->user(), $this->detailGroupId, $this->detailStageId);
        } catch (ResourceNotFoundException) {
            abort(404);
        } catch (NotAuthorizedException $e) {
            abort(403, $e->getMessage());
        }
    }

    /**
     * @return list<string>
     */
    private function incompleteLabels(CoordinatorQueueItem $item): array
    {
        $labels = [];
        foreach ($item->detail->files as $file) {
            if (($this->tandaBerkas[$file->key] ?? null) === CoordinatorApprovalService::MARK_INCOMPLETE) {
                $labels[] = $file->label;
            }
        }

        return $labels;
    }

    private function finishDecision(CoordinatorApprovalService $service, int $groupId, string $result): void
    {
        $code = null;
        foreach ($service->historyForTab($this->user(), $this->tab) as $decision) {
            if ($decision->groupId === $groupId) {
                $code = $decision->groupCode;
                break;
            }
        }

        $this->simulasi = '';
        $this->kembaliKeDaftar();
        $this->pesanSukses = 'Pengajuan '.($code ?? 'kelompok')." {$result}.";
    }

    private function resetDetailState(): void
    {
        $this->tandaBerkas = [];
        $this->modalKeputusan = null;
        $this->catatanPenolakan = '';
        $this->pratinjauBerkasKey = null;
        $this->pesanGalat = null;
        $this->resetValidation();
    }

    private function firstError(ValidationException $e, string $fallback): string
    {
        $first = collect($e->errors())->flatten()->first();

        return is_string($first) ? $first : $fallback;
    }

    private function user(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
