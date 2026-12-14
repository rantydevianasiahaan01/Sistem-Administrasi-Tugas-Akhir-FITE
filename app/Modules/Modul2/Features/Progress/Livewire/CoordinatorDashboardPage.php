<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Progress\Livewire;

use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Models\User;
use App\Modules\Modul2\Features\Progress\Services\CoordinatorDashboardService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Dashboard Koordinator TA (F12.3) dengan peringatan dini (F12.5). Figma: K11 (Dashboard Koordinator TA · Ringkasan Asesmen).
 */
final class CoordinatorDashboardPage extends Component
{
    /** Saringan tabel progres: semua | perhatian (AC-F12.3-02). */
    #[Url(as: 'saring')]
    public string $saring = 'semua';

    public ?string $pesan = null;

    public function kirimPengingat(int $groupId, CoordinatorDashboardService $dashboard): void
    {
        $user = $this->koordinator();
        $terkirim = $dashboard->remind((int) $user->study_program_id, $groupId);

        $this->pesan = $terkirim
            ? 'Pengingat terkirim ke anggota kelompok dan Pembimbing 1.'
            : 'Pengingat tidak dapat dikirim untuk kelompok ini.';
    }

    public function render(CoordinatorDashboardService $dashboard, PeriodReader $periods): View
    {
        $user = $this->koordinator();
        $data = $dashboard->forProgram((int) $user->study_program_id);
        $rows = $this->saring === 'perhatian'
            ? array_values(array_filter($data['rows'], fn (array $r): bool => $r['flag'] !== null))
            : $data['rows'];

        return view('modul2-progress::livewire.coordinator-dashboard-page', [
            ...$data,
            'tampil' => $rows,
            'programCode' => $periods->studyProgram((int) $user->study_program_id)->code,
            'todayLabel' => now('Asia/Jakarta')->locale('id')->translatedFormat('l, j F Y'),
        ]);
    }

    private function koordinator(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->isCoordinator() && $user->is_active && $user->study_program_id !== null, 403, 'Halaman ini untuk Koordinator TA.');

        return $user;
    }
}
