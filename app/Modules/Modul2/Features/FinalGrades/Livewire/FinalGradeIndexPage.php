<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\FinalGrades\Livewire;

use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Models\User;
use App\Modules\Modul2\Features\FinalGrades\Services\FinalGradeWorkspace;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Halaman Nilai Akhir Koordinator TA: daftar kelompok beserta kemajuan asesmen dan status nilainya (F10.1).
 * Figma: M10 › 142:64 (daftar kelompok & kemajuan).
 */
final class FinalGradeIndexPage extends Component
{
    public function render(FinalGradeWorkspace $workspace, PeriodReader $periods): View
    {
        $user = $this->koordinator();
        $groups = $workspace->groups((int) $user->study_program_id);

        return view('modul2-final-grades::livewire.final-grade-index-page', [
            'groups' => $groups,
            'programCode' => $periods->studyProgram((int) $user->study_program_id)->code,
            'finalStage' => $groups[0]['finalStage'] ?? 'Sidang TA-II',
            'completedCount' => count(array_filter($groups, fn (array $g): bool => $g['completed'])),
            'publishedCount' => count(array_filter($groups, fn (array $g): bool => $g['gradeStatus'] === 'published')),
        ]);
    }

    /** Hanya Koordinator TA aktif yang memiliki prodi. */
    private function koordinator(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->isCoordinator() && $user->is_active && $user->study_program_id !== null, 403, 'Halaman ini untuk Koordinator TA.');

        return $user;
    }
}
