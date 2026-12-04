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
 * Halaman /verifikasi-kelayakan/{registration} (FR-M02-03 AC1–AC4): checklist per syarat + bukti,
 * saran hasil cek otomatis, keputusan Layak / Perlu perbaikan / Tidak layak (KOOR; BAAF lihat saja).
 */
final class VerificationShow extends Component
{
    public int $registrationId;

    /** @var array<int|string, string> id syarat → met|not_met */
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
            $this->results[$rid] = $i['check_result'] ?? $i['suggested_result'] ?? 'met';
            $this->flags[$rid] = (bool) $i['needs_fix'];
        }
    }

    public function verify(RegistrationVerificationService $service): void
    {
        $this->notice = $this->problem = null;
        $this->resetErrorBag();
        $r = TaRegistration::query()->findOrFail($this->registrationId);
        Gate::authorize('verify', $r);

        $items = collect($this->results)->map(fn ($res, $rid) => [
            'eligibility_requirement_id' => (int) $rid,
            'check_result' => $res,
            'needs_fix' => (bool) ($this->flags[$rid] ?? false),
        ])->values()->all();

        try {
            $service->verify($r, Auth::user(), $this->decision, $items, $this->reason === '' ? null : $this->reason);
            $this->notice = 'Keputusan disimpan dan mahasiswa diberi notifikasi.';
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
