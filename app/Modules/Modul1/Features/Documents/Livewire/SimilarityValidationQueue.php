<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Documents\Livewire;

use App\Contracts\Modul1\Common\ContractException;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Models\User;
use App\Modules\Modul1\Contracts\Grouping\GroupReader;
use App\Modules\Modul1\Features\Documents\Models\SimilarityCheck;
use App\Modules\Modul1\Features\Documents\Services\DocumentPresenter;
use App\Modules\Modul1\Features\Documents\Services\SimilarityService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Koordinator TA · Validasi Turnitin & Formulir › Turnitin & GenAI (FR-M05-04, 12 Des 2026): hasil cek semua kelompok
 * prodi diputuskan langsung di sini (Terima, atau Tolak dengan catatan), lalu riwayat.
 */
final class SimilarityValidationQueue extends Component
{
    public string $notice = '';

    public ?int $targetId = null;

    public string $catatan = '';

    public function mount(): void
    {
        abort_unless($this->user()->isCoordinator(), 403);
    }

    public function terima(int $id, SimilarityService $svc): void
    {
        $this->putuskan($id, 'pass', null, $svc);
    }

    public function bukaTolak(int $id): void
    {
        $this->targetId = $id;
        $this->reset('catatan');
        $this->resetValidation();
        $this->dispatch('buka-modal', 'q-tolak-similarity');
    }

    public function tolak(SimilarityService $svc): void
    {
        if ($this->putuskan((int) $this->targetId, 'fail', $this->catatan, $svc)) {
            $this->dispatch('tutup-modal', 'q-tolak-similarity');
        }
    }

    public function render(GroupAccessGate $gate, DocumentPresenter $presenter): View
    {
        $user = $this->user();
        $checks = SimilarityCheck::query()->whereIn('ta_group_id', $this->groupIds())->orderByDesc('updated_at')->get();
        $groups = [];
        foreach ($checks->pluck('ta_group_id')->unique() as $id) {
            $groups[(int) $id] = $gate->summary((int) $id);
        }
        $rows = $checks->map(fn (SimilarityCheck $c) => $presenter->similarity($c, $user) + ['group' => $groups[$c->ta_group_id], 'created_at' => $c->created_at]);

        return view('modul1-documents::livewire.similarity-validation-queue', [
            'menunggu' => $rows->where('status', 'pending')->sortBy('created_at')->values(),
            'riwayat' => $rows->where('status', '!=', 'pending')->take(30)->values(),
        ]);
    }

    private function putuskan(int $id, string $hasil, ?string $catatan, SimilarityService $svc): bool
    {
        $this->resetValidation();
        $this->notice = '';
        $check = SimilarityCheck::query()->whereIn('ta_group_id', $this->groupIds())->findOrFail($id);
        try {
            $svc->validate($check, $this->user(), $hasil, $catatan);
            $nama = app(GroupAccessGate::class)->summary($check->ta_group_id)->name;
            $this->notice = $hasil === 'pass' ? "Hasil Turnitin & GenAI $nama diterima." : "Hasil Turnitin & GenAI $nama ditolak dan dikirim ke kelompok.";

            return true;
        } catch (ValidationException $e) {
            $this->addError('catatan', collect($e->errors())->flatten()->first());
        } catch (ContractException $e) {
            $this->addError('aksi', $e->getMessage());
            $this->dispatch('tutup-modal');
        }

        return false;
    }

    /** @return list<int> kelompok prodi Koordinator pada periode aktif yang pembimbingnya sudah dipublikasikan */
    private function groupIds(): array
    {
        $user = $this->user();
        if ($user->study_program_id === null) {
            return [];
        }
        $gate = app(GroupAccessGate::class);
        $period = app(PeriodReader::class)->activePeriod((int) $user->study_program_id);

        return array_values(array_filter(app(GroupReader::class)->groupIdsInProgram((int) $user->study_program_id, $period?->id),
            fn ($id) => $gate->summary($id)->supervisorsPublished));
    }

    private function user(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
