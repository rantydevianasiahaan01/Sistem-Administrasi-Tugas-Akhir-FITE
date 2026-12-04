<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Registration\Http\Controllers;

use App\Modules\Modul1\Features\Registration\Models\TaRegistration;
use App\Modules\Modul1\Features\Registration\Services\RegistrationScope;
use App\Modules\Modul1\Features\Registration\Services\StudentRegistrationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Halaman web Registration (Route API §6 "Halaman web M02", §5 halaman syarat kelayakan). */
final class RegistrationPageController
{
    /** /pendaftaran (MHS). */
    public function form(): View
    {
        Gate::authorize('create', TaRegistration::class);

        return view('modul1-registration::pages.form');
    }

    /** /pendaftaran/riwayat (MHS, FR-M02-04 AC2). */
    public function history(Request $request, StudentRegistrationService $service): View
    {
        Gate::authorize('create', TaRegistration::class);

        return view('modul1-registration::pages.history', ['registration' => $service->current($request->user())]);
    }

    /** /verifikasi-kelayakan (KOOR, BAAF lihat). */
    public function queue(): View
    {
        Gate::authorize('viewAny', TaRegistration::class);

        return view('modul1-registration::pages.queue');
    }

    /** /verifikasi-kelayakan/{registration}. */
    public function show(TaRegistration $registration): View
    {
        Gate::authorize('view', $registration);

        return view('modul1-registration::pages.show', ['registration' => $registration]);
    }

    /** /konfigurasi/{studyProgram}/{period}/syarat-kelayakan (KOOR prodi, FR-M01-05). */
    public function eligibility(Request $request, RegistrationScope $scope, int $studyProgram, int $period): View
    {
        $scope->configPeriod($studyProgram, $period);
        $scope->authorizeConfigEdit($request->user(), $studyProgram);

        return view('modul1-registration::pages.eligibility', ['studyProgram' => $studyProgram, 'period' => $period]);
    }

    /** /konfigurasi/syarat-kelayakan: ke prodi + periode aktif Koordinator. */
    public function eligibilityHome(Request $request, RegistrationScope $scope): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isCoordinator() && $user->study_program_id !== null, 403, 'Halaman ini untuk Koordinator TA.');
        $period = $scope->activePeriodOf($user);
        abort_if($period === null, 404, 'Prodi Anda belum punya periode aktif.');

        return redirect()->route('m1.config.eligibility', ['studyProgram' => $user->study_program_id, 'period' => $period->id]);
    }
}
