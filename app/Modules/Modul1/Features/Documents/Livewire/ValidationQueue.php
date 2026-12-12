<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Documents\Livewire;

use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Models\User;
use App\Modules\Modul1\Contracts\Documents\CoordinatorDocumentQueue;
use App\Modules\Modul1\Contracts\Grouping\GroupReader;
use App\Modules\Modul1\Contracts\Guidance\GuidanceProgressReader;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Koordinator TA · Validasi Dokumen (Figma K10; 12 Des 2026): tab Turnitin & GenAI dan Formulir bimbingan, ditambah tab
 * Dokumen asesmen bila ada dokumen bertanda "divalidasi Koordinator TA" yang menunggu (LA MoM dihapus dari alur).
 * Setiap tab adalah antrean milik fitur pemiliknya (Documents, Guidance), sehingga keputusan diambil langsung di sini,
 * tanpa membuka ruang kelompok.
 */
final class ValidationQueue extends Component
{
    #[Url]
    public string $tab = 'turnitin';

    public function render(GroupReader $groups, GroupAccessGate $gate, GuidanceProgressReader $guidance, PeriodReader $periods, CoordinatorDocumentQueue $documents): View
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->isCoordinator() && $user->study_program_id !== null, 403);
        $period = $periods->activePeriod((int) $user->study_program_id);
        $ids = array_values(array_filter($groups->groupIdsInProgram((int) $user->study_program_id, $period?->id),
            fn ($id) => $gate->summary($id)->supervisorsPublished));

        return view('modul1-documents::livewire.validation-queue', [
            'total' => [
                'turnitin' => $documents->similarityWaitingCount($ids),
                'formulir' => $ids === [] ? 0 : (int) array_sum(array_column($guidance->coordinatorQueue($ids), 'forms_pending')),
                'asesmen' => (int) array_sum($documents->waitingCounts($ids)),
            ],
        ]);
    }
}
