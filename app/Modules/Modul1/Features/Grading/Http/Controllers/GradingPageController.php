<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grading\Http\Controllers;

use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Modules\Modul1\Features\Grading\Services\GradingScope;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Halaman web Grading (Route API v3 §5 "Halaman web M01"). `/konfigurasi/penilaian` mengarahkan
 * Koordinator ke prodi dan periode aktifnya.
 */
final class GradingPageController
{
    public function __construct(
        private readonly GradingScope $scope,
        private readonly PeriodReader $periods,
    ) {}

    public function assessmentHome(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isCoordinator() && $user->study_program_id !== null, 403, 'Halaman ini untuk Koordinator TA.');
        $period = $this->periods->activePeriod($user->study_program_id);
        abort_if($period === null, 404, 'Prodi Anda belum punya periode aktif. Aktifkan periode di Master Data.');

        return redirect()->route('m1.config.assessment', ['studyProgram' => $user->study_program_id, 'period' => $period->id]);
    }

    /** /konfigurasi/{studyProgram}/{period}/penilaian (FR-M01-06): Koordinator prodi ubah, BAAF lihat. */
    public function assessment(Request $request, int $studyProgram, int $period): View
    {
        $this->scope->authorizeView($request->user(), $studyProgram);
        $this->scope->period($studyProgram, $period);

        return view('modul1-grading::pages.assessment', ['studyProgram' => $studyProgram, 'period' => $period]);
    }
}
