<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Registration\Livewire;

use App\Modules\Modul1\Features\Registration\Models\TaRegistration;
use App\Modules\Modul1\Features\Registration\Services\RegistrationPresenter;
use App\Modules\Modul1\Features\Registration\Services\RegistrationVerificationService;
use App\Shared\Navigation\CurrentRole;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Halaman /verifikasi-kelayakan (FR-M02-03 AC1; Figma K02 "Antrean Verifikasi Pendaftaran"):
 * antrean pendaftaran; KOOR prodinya, BAAF semua (lihat).
 */
final class VerificationQueue extends Component
{
    use WithPagination;

    /** all = seluruh pendaftaran yang sudah diajukan (Figma K02), atau satu status. */
    #[Url]
    public string $status = 'all';

    #[Url(as: 'cari')]
    public string $search = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', TaRegistration::class);
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render(RegistrationVerificationService $service): View
    {
        $status = in_array($this->status, TaRegistration::STATUSES, true) ? $this->status : 'all';

        return view('modul1-registration::livewire.verification-queue', [
            'page' => $service->queue(Auth::user(), ['status' => $status, 'search' => $this->search, 'per_page' => 20, 'sort' => 'terbaru']),
            'labels' => array_diff_key(RegistrationPresenter::STATUS_LABELS, ['draft' => 1]),
            'status' => $status,
            'prodi' => explode(' · ', CurrentRole::periodeKoordinator(Auth::user())['label'] ?? '')[0] ?: null,
        ]);
    }
}
