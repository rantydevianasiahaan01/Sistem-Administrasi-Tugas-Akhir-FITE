<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Registration\Livewire;

use App\Contracts\Modul1\Common\ContractException;
use App\Modules\Modul1\Features\Registration\Models\TaRegistration;
use App\Modules\Modul1\Features\Registration\Services\RegistrationPresenter;
use App\Modules\Modul1\Features\Registration\Services\RegistrationVerificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Halaman /verifikasi-kelayakan/{registration} (FR-M02-03 AC1–AC4; Figma K-01b/K-01c, HTML v6
 * "Verifikasi Pendaftaran · <nama>"): tiap syarat ditandai Memenuhi / Tidak Memenuhi berdampingan dengan
 * bukti, lalu "Terima" (semua Memenuhi → Layak) atau "Perlu Perbaikan" (ada Tidak Memenuhi → wajib catatan;
 * item Tidak Memenuhi dikirim ke mahasiswa untuk diganti). KOOR memutuskan; BAAF hanya melihat.
 */
final class VerificationShow extends Component
{
    public int $registrationId;

    /** @var array<int|string, string|null> id syarat → met|not_met (null = belum diperiksa) */
    public array $results = [];

    /** @var array<int|string, bool> id syarat → perlu diganti */
    public array $flags = [];

    public string $decision = 'eligible';

    public string $reason = '';

    public ?string $notice = null;

    public ?string $problem = null;

    public function mount(int $registrationId, RegistrationPresenter $presenter): void
    {
        $r = TaRegistration::query()->findOrFail($registrationId);
        Gate::authorize('view', $r);
        $this->registrationId = $r->id;
        foreach ($presenter->present($r, Auth::user())['items'] as $i) {
            $rid = $i['eligibility_requirement_id'];
            // Mulai "belum diperiksa" agar Koordinator menandai tiap item secara sadar (US-M02-03 AC1).
            $this->results[$rid] = $i['check_result'];
            $this->flags[$rid] = (bool) $i['needs_fix'];
        }
    }

    /** Tombol "Terima": semua item Memenuhi → Layak. */
    public function terima(RegistrationVerificationService $service): void
    {
        $this->decision = 'eligible';
        $this->reason = '';
        $this->flags = array_map(fn () => false, $this->results);
        $this->verify($service);
    }

    /** Tombol "Kirim" di modal "Kembalikan untuk perbaikan": item Tidak Memenuhi ditandai perlu diganti. */
    public function kembalikan(RegistrationVerificationService $service): void
    {
        $this->resetErrorBag();
        if (trim($this->reason) === '') {
            $this->addError('reason', 'Catatan perbaikan wajib diisi.');

            return;
        }
        $this->decision = 'needs_fix';
        $this->flags = array_map(fn ($res) => $res === 'not_met', $this->results);
        $this->verify($service);
        if ($this->getErrorBag()->isEmpty() && $this->problem === null) {
            $this->dispatch('tutup-modal', name: 'kembalikan');
        }
    }

    public function verify(RegistrationVerificationService $service): void
    {
        $this->notice = $this->problem = null;
        $this->resetErrorBag();
        $r = TaRegistration::query()->findOrFail($this->registrationId);
        Gate::authorize('verify', $r);

        if (in_array(null, $this->results, true)) {
            $this->addError('items', 'Tandai semua item Memenuhi atau Tidak Memenuhi terlebih dahulu.');

            return;
        }

        $items = collect($this->results)->map(fn ($res, $rid) => [
            'eligibility_requirement_id' => (int) $rid,
            'check_result' => $res,
            'needs_fix' => (bool) ($this->flags[$rid] ?? false),
        ])->values()->all();

        try {
            $service->verify($r, Auth::user(), $this->decision, $items, $this->reason === '' ? null : $this->reason);
            $label = RegistrationPresenter::STATUS_LABELS[$this->decision] ?? $this->decision;
            $this->notice = "Keputusan disimpan: {$label}. Mahasiswa diberi notifikasi.";
        } catch (ValidationException $e) {
            foreach ($e->errors() as $key => $messages) {
                $this->addError($key, $messages[0]);
            }
        } catch (ContractException $e) {
            $this->problem = $e->getMessage();
        }
    }

    public function render(RegistrationPresenter $presenter): View
    {
        $r = TaRegistration::query()->findOrFail($this->registrationId);

        return view('modul1-registration::livewire.verification-show', [
            'r' => $presenter->present($r, Auth::user()),
        ]);
    }
}
