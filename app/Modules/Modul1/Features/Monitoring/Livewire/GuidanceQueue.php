<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Monitoring\Livewire;

use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Models\User;
use App\Modules\Modul1\Contracts\Documents\CoordinatorDocumentQueue;
use App\Modules\Modul1\Contracts\Grouping\GroupReader;
use App\Modules\Modul1\Contracts\Guidance\GuidanceProgressReader;
use App\Modules\Modul1\Contracts\WeeklyReports\WeeklyReportReader;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Koordinator · Validasi MoM & LA (prototipe v6 K-20, langkah 9 & 11): ringkasan angka lalu tab MoM mingguan,
 * LA mingguan, dan LA MoM per kegiatan. Antrean per tab adalah komponen milik fitur pemiliknya
 * (Guidance, WeeklyReports, Documents) sehingga aksi Validasi/Kembalikan/Feedback berjalan lewat layanannya sendiri.
 */
final class GuidanceQueue extends Component
{
    public string $tab = 'mom';

    public function render(GroupReader $groups, GroupAccessGate $gate, GuidanceProgressReader $guidance, WeeklyReportReader $reports, PeriodReader $periods, CoordinatorDocumentQueue $documents): View
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->isCoordinator() && $user->study_program_id !== null, 403);
        $period = $periods->activePeriod((int) $user->study_program_id);
        $ids = array_values(array_filter($groups->groupIdsInProgram((int) $user->study_program_id, $period?->id),
            fn ($id) => $gate->summary($id)->supervisorsPublished));
        $mom = $guidance->coordinatorQueue($ids);
        $la = $reports->coordinatorQueue($ids);
        $docs = $documents->waitingCounts($ids);
        $rows = array_map(fn ($id) => ['group' => $gate->summary($id)] + $mom[$id] + $la[$id] + ['lamom_waiting' => $docs[$id] ?? 0], $ids);

        $sum = fn (string $k): int => (int) array_sum(array_column($rows, $k));

        return view('modul1-monitoring::livewire.guidance-queue', [
            'rows' => $rows,
            'total' => ['without_feedback' => $sum('without_feedback'), 'moms' => $sum('moms_approved'), 'pending' => $sum('pending'),
                'moms_waiting' => $sum('moms_waiting'), 'la_waiting' => $sum('waiting'), 'lamom_waiting' => $sum('lamom_waiting')],
        ]);
    }
}
