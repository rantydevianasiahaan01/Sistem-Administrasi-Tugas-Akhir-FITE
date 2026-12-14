<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\FinalGrades\Http\Controllers;

use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Models\User;
use App\Modules\Modul2\Features\FinalGrades\Services\FinalGradeExportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * F10.5: unduh Excel nilai akhir final prodi Koordinator untuk satu periode. Selain Koordinator TA aktif ditolak (AC-F10.5-02),
 * periode harus milik prodinya, dan bila belum ada nilai final pengguna dikembalikan dengan keterangan data kosong (AC-F10.5-03).
 */
final class FinalGradeExportController
{
    public function __invoke(Request $request, FinalGradeExportService $exports, PeriodReader $periods): BinaryFileResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isCoordinator() && $user->is_active && $user->study_program_id !== null, 403, 'Ekspor nilai hanya untuk Koordinator TA.');

        $programId = (int) $user->study_program_id;
        $periodId = (int) ($request->query('periode') ?: $periods->activePeriod($programId)?->id);
        $period = $periods->find($periodId);
        abort_unless($period !== null && $period->studyProgramId === $programId, 404, 'Periode tidak ditemukan pada prodi Anda.');

        $file = $exports->export($programId, $periodId, $user->id);

        if ($file === null) {
            return back()->with('error', "Belum ada nilai final pada periode {$period->name}. Nilai baru dapat diekspor setelah difinalisasi Koordinator.");
        }

        return response()->download($file['path'], $file['name'], [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }
}
