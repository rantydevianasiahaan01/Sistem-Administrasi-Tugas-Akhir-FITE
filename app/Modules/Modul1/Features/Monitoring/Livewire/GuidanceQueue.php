<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Monitoring\Livewire;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Koordinator · Validasi MoM (prototipe v6 K-20, langkah 9). LA mingguan dan LA MoM dihapus dari alur (12 Des 2026); antreannya adalah komponen milik Guidance sehingga Validasi/Kembalikan/Feedback
 * berjalan lewat layanannya sendiri.
 */
final class GuidanceQueue extends Component
{
    public function render(): View
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->isCoordinator() && $user->study_program_id !== null, 403);

        return view('modul1-monitoring::livewire.guidance-queue');
    }
}
