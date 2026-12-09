<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Progress\Livewire;

use App\Models\User;
use App\Modules\Modul2\Features\Progress\Services\StatisticsService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Monitoring & Statistik Koordinator TA (F12.6, Figma K16): lintas prodi per periode dan lintas periode per prodi.
 */
final class StatisticsPage extends Component
{
    #[Url(as: 'periode')]
    public string $periode = '';

    #[Url(as: 'prodi')]
    public ?int $prodi = null;

    public function mount(StatisticsService $stats): void
    {
        $user = $this->koordinator();
        $this->periode = in_array($this->periode, $stats->periodNames(), true)
            ? $this->periode
            : (string) (DB::table('academic_periods')->where('study_program_id', $user->study_program_id)
                ->where('status', 'active')->value('name') ?? ($stats->periodNames()[0] ?? ''));
        $this->prodi = array_key_exists((int) $this->prodi, $stats->programs()) ? (int) $this->prodi : (int) $user->study_program_id;
    }

    public function render(StatisticsService $stats): View
    {
        $this->koordinator();
        $programs = $stats->programs();
        $prodi = array_key_exists((int) $this->prodi, $programs) ? (int) $this->prodi : (int) auth()->user()->study_program_id;

        return view('modul2-progress::livewire.statistics-page', [
            'periods' => $stats->periodNames(),
            'programs' => $programs,
            'lintasProdi' => $this->periode === '' ? [] : $stats->crossProgram($this->periode),
            'lintasPeriode' => $stats->crossPeriod($prodi),
            'kodeProdi' => $programs[$prodi] ?? '',
        ]);
    }

    private function koordinator(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->isCoordinator() && $user->is_active && $user->study_program_id !== null, 403, 'Halaman ini untuk Koordinator TA.');

        return $user;
    }
}
