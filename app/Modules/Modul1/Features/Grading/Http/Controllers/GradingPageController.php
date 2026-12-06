<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grading\Http\Controllers;

use App\Contracts\Modul1\MasterData\PeriodReader;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Route API §5 (M01): /konfigurasi/{prodi}/{periode}/penilaian (+ pintu /konfigurasi/penilaian ke periode aktif). */
final class GradingPageController
{
    public function __construct(private readonly PeriodReader $periods) {}

    public function home(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isCoordinator() && $user->study_program_id !== null, 403, 'Halaman ini untuk Koordinator TA.');
        $period = $this->periods->activePeriod((int) $user->study_program_id);
        abort_if($period === null, 404, 'Prodi Anda belum punya periode aktif.');

        return redirect()->route('m1.config.grading', ['studyProgram' => $user->study_program_id, 'period' => $period->id]);
    }

    public function show(Request $request, int $studyProgram, int $period): View
    {
        $p = $this->periods->find($period);
        abort_if($p === null || $p->studyProgramId !== $studyProgram, 404);
        $user = $request->user();
        abort_unless($user->isBaaf() || $user->isCoordinatorOf($studyProgram), 403);

        return view('modul1-grading::pages.settings', ['studyProgram' => $studyProgram, 'period' => $period]);
    }
}
