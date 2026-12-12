<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\FinalGrades\Livewire;

use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul2\Features\FinalGrades\Services\FinalGradeWorkspace;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Halaman Nilai mahasiswa (F10.4): terkunci sampai Koordinator mempublikasikan nilai, lalu menampilkan nilai akhir dan grade tiap fase.
 * Figma: M10 › 143:3077 (menu terkunci sebelum publikasi), 143:3190 (nilai akhir TA-I & TA-II terbit; kartu hash dan rekap
 * bertanda tangan tidak dipakai, sesuai PRD/ERD v2.1). Mahasiswa hanya melihat total dan grade, bukan rincian per penilai.
 */
final class StudentFinalGradePage extends Component
{
    public function render(FinalGradeWorkspace $workspace): View
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->account_type === AccountType::Student, 403, 'Halaman ini untuk mahasiswa.');

        return view('modul2-final-grades::livewire.student-final-grade-page', [
            'cards' => $workspace->publishedFor($user->id),
        ]);
    }
}
