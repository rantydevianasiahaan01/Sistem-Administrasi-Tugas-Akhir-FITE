<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Documents\Livewire;

use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Models\User;
use App\Modules\Modul1\Contracts\Grouping\GroupReader;
use App\Modules\Modul1\Contracts\Guidance\GuidanceProgressReader;
use App\Modules\Modul1\Features\Documents\Models\SimilarityCheck;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Koordinator · Validasi Dokumen (Figma K10): kelompok prodi dengan formulir bimbingan dan hasil Turnitin & GenAI
 * yang menunggu keputusan. Keputusan diambil di tab Dokumen ruang kelompok (tombol Lolos/Tidak lolos, Setujui/Minta revisi).
 */
final class ValidationQueue extends Component
{
    public string $filter = 'menunggu';

    public function render(GroupReader $groups, GroupAccessGate $gate, GuidanceProgressReader $guidance, PeriodReader $periods): View
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->isCoordinator() && $user->study_program_id !== null, 403);
        $period = $periods->activePeriod((int) $user->study_program_id);
        $ids = $groups->groupIdsInProgram((int) $user->study_program_id, $period?->id);
        $queue = $guidance->coordinatorQueue($ids);
        $sim = SimilarityCheck::query()->whereIn('ta_group_id', $ids)->get()->groupBy('ta_group_id');

        $rows = [];
        foreach ($ids as $id) {
            $g = $gate->summary($id);
            if (! $g->supervisorsPublished) {
                continue;
            }
            $s = $sim->get($id, collect());
            $row = ['group' => $g, 'forms' => $queue[$id]['forms_pending'] ?? 0, 'sim_pending' => $s->where('status', 'pending')->count(),
                'sim_passed' => $s->where('status', 'passed')->count(), 'sim_failed' => $s->where('status', 'failed')->count()];
            if ($this->filter === 'menunggu' && $row['forms'] + $row['sim_pending'] === 0) {
                continue;
            }
            $rows[] = $row;
        }

        return view('modul1-documents::livewire.validation-queue', [
            'rows' => $rows,
            'total' => ['forms' => array_sum(array_column($rows, 'forms')), 'sim' => array_sum(array_column($rows, 'sim_pending'))],
        ]);
    }
}
