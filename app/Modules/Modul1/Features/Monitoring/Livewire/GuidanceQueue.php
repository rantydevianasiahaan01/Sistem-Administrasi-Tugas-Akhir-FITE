<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Monitoring\Livewire;

use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Models\User;
use App\Modules\Modul1\Contracts\Grouping\GroupReader;
use App\Modules\Modul1\Contracts\Guidance\GuidanceProgressReader;
use App\Modules\Modul1\Contracts\WeeklyReports\WeeklyReportReader;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Koordinator · Validasi MoM & LA (Figma K09): ringkasan per kelompok — MoM disetujui pembimbing (dapat dibatalkan),
 * LA menunggu Pembimbing Utama, LA belum diberi feedback, LA terlambat. Tindakan di tab ruang kelompok.
 */
final class GuidanceQueue extends Component
{
    public string $tab = 'la';

    public function render(GroupReader $groups, GroupAccessGate $gate, GuidanceProgressReader $guidance, WeeklyReportReader $reports, PeriodReader $periods): View
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->isCoordinator() && $user->study_program_id !== null, 403);
        $period = $periods->activePeriod((int) $user->study_program_id);
        $ids = array_values(array_filter($groups->groupIdsInProgram((int) $user->study_program_id, $period?->id),
            fn ($id) => $gate->summary($id)->supervisorsPublished));
        $mom = $guidance->coordinatorQueue($ids);
        $la = $reports->coordinatorQueue($ids);
        $rows = array_map(fn ($id) => ['group' => $gate->summary($id)] + $mom[$id] + $la[$id], $ids);

        return view('modul1-monitoring::livewire.guidance-queue', [
            'rows' => $rows,
            'total' => ['without_feedback' => array_sum(array_column($rows, 'without_feedback')), 'moms' => array_sum(array_column($rows, 'moms_approved')),
                'pending' => array_sum(array_column($rows, 'pending'))],
        ]);
    }
}
