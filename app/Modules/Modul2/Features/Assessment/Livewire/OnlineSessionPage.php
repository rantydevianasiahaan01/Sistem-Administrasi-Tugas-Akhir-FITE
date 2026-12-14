<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Livewire;

use App\Models\User;
use App\Modules\Modul2\Features\Assessment\Services\OnlineSessionWorkspace;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Tautan rapat dan rekaman satu sidang daring bagi pihak terkait: mahasiswa anggota kelompok, pembimbing, penguji,
 * Koordinator TA prodi, dan BAAF (F08.10). Belum ada frame Figma; mengikuti gaya kartu Ruang Ujian.
 */
final class OnlineSessionPage extends Component
{
    public int $scheduleId = 0;

    public function mount(int $scheduleId, OnlineSessionWorkspace $workspace): void
    {
        $this->scheduleId = $scheduleId;
        $this->jadwal($workspace);
    }

    public function render(OnlineSessionWorkspace $workspace): View
    {
        return view('modul2-assessment::livewire.online-session-page', ['jadwal' => $this->jadwal($workspace)]);
    }

    /**
     * @return array<string, mixed>
     */
    private function jadwal(OnlineSessionWorkspace $workspace): array
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);
        $schedule = $workspace->find($this->scheduleId) ?? abort(404);
        abort_unless($workspace->canView($schedule, $user), 403, 'Anda bukan pihak terkait sidang ini.');

        return $schedule;
    }
}
