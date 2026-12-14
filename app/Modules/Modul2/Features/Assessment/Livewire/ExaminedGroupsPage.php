<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Livewire;

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Models\User;
use App\Modules\Modul2\Features\Assessment\Services\ExaminedGroupsService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Halaman "Anak Penguji" pada Modul 2 (F08.1 / F12.2):
 * menampilkan daftar kelompok tempat dosen yang login ditetapkan sebagai penguji
 * beserta peran, jadwal pelaksanaan, tahap/status, dan tautan menuju Ruang Ujian.
 */
final class ExaminedGroupsPage extends Component
{
    #[Url(as: 'simulasi', except: '')]
    public string $simulasi = '';

    public function mount(ExaminedGroupsService $service): void
    {
        try {
            /** @var User|null $user */
            $user = auth()->user();
            $service->authorizeLecturer($user);
        } catch (NotAuthorizedException $e) {
            abort(403, $e->getMessage());
        }
    }

    public function render(ExaminedGroupsService $service): View
    {
        try {
            /** @var User|null $user */
            $user = auth()->user();
            $lecturer = $service->authorizeLecturer($user);
        } catch (NotAuthorizedException $e) {
            abort(403, $e->getMessage());
        }

        return view('modul2-assessment::livewire.examined-groups-page', [
            'rows' => $service->forLecturer($lecturer, $this->activeSimulasi()),
        ]);
    }

    private function activeSimulasi(): string
    {
        if (! app()->environment('local', 'testing')) {
            return '';
        }

        $candidate = strtolower(trim($this->simulasi !== '' ? $this->simulasi : (string) request()->query('simulasi', '')));

        return in_array($candidate, ['contoh', 'penguji2', 'terisi', 'kosong'], true) ? $candidate : '';
    }
}
