<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Livewire;

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Models\User;
use App\Modules\Modul2\Features\Assessment\Services\ExaminedGroupsService;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Halaman "Anak Bimbingan" Modul 2 (temuan demo 17, menggantikan prototipe m2-dsn-bimbingan):
 * kelompok tempat dosen menjadi Pembimbing 1/2, peran dari Modul 1, jadwal/tahap, dan tautan Ruang Ujian.
 */
final class SupervisedGroupsPage extends Component
{
    public function mount(ExaminedGroupsService $service): void
    {
        $this->lecturer($service);
    }

    public function render(ExaminedGroupsService $service): View
    {
        return view('modul2-assessment::livewire.examined-groups-page', [
            'rows' => $service->supervisedFor($this->lecturer($service)),
            'judul' => 'Anak Bimbingan',
            'deskripsi' => 'Kelompok tempat Anda menjadi Pembimbing 1 atau Pembimbing 2. Buka Ruang Ujian untuk meninjau berkas pengajuan dan mengikuti seminar/sidang kelompok.',
            'labelDaftar' => 'Daftar kelompok bimbingan',
            'kosongJudul' => 'Belum ada kelompok yang Anda bimbing',
            'kosongTeks' => 'Anda belum ditetapkan sebagai Pembimbing 1 atau Pembimbing 2 pada kelompok mana pun, atau pembimbing kelompok belum dipublikasikan.',
            'warnaPeran' => 'bg-[#EFF6FF] text-[#004C99]',
        ]);
    }

    private function lecturer(ExaminedGroupsService $service): User
    {
        try {
            /** @var User|null $user */
            $user = auth()->user();

            return $service->authorizeLecturer($user);
        } catch (NotAuthorizedException $e) {
            abort(403, $e->getMessage());
        }
    }
}
