<?php

declare(strict_types=1);

// Fitur Registration — Route API v3 §5 (CP/eligibility-requirements, FR-M01-05) dan §6
// (pendaftaran mahasiswa FR-M02-01, -02, -04; verifikasi Koordinator FR-M02-03).

use App\Modules\Modul1\Features\Registration\Http\Controllers\EligibilityRequirementController;
use App\Modules\Modul1\Features\Registration\Http\Controllers\RegistrationVerificationController;
use App\Modules\Modul1\Features\Registration\Http\Controllers\StudentRegistrationController;
use App\Modules\Modul1\Features\Registration\Models\TaRegistration;
use Illuminate\Support\Facades\Route;

Route::bind('registration', fn (string $value) => TaRegistration::query()->findOrFail((int) $value));

// Syarat kelayakan per prodi-periode (FR-M01-05).
Route::prefix('config/study-programs/{studyProgram}/periods/{period}/eligibility-requirements')
    ->whereNumber(['studyProgram', 'period'])->name('config.eligibility-requirements.')
    ->controller(EligibilityRequirementController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('{eligibilityRequirement}', 'update')->whereNumber('eligibilityRequirement')->name('update');
        Route::delete('{eligibilityRequirement}', 'destroy')->whereNumber('eligibilityRequirement')->name('destroy');
        Route::patch('{eligibilityRequirement}/status', 'status')->whereNumber('eligibilityRequirement')->name('status');
    });

// Pendaftaran oleh mahasiswa (FR-M02-01, -02, -04).
Route::controller(StudentRegistrationController::class)->group(function () {
    Route::get('me/registration', 'me')->name('me.registration');
    Route::post('registrations', 'store')->name('registrations.store');
    Route::put('registrations/{registration}', 'update')->whereNumber('registration')->name('registrations.update');
    Route::post('registrations/{registration}/evidences', 'storeEvidence')->whereNumber('registration')
        ->middleware('throttle:uploads')->name('registrations.evidences.store');
    Route::delete('registrations/{registration}/evidences/{evidence}', 'destroyEvidence')
        ->whereNumber(['registration', 'evidence'])->name('registrations.evidences.destroy');
    Route::post('registrations/{registration}/submit', 'submit')->whereNumber('registration')->name('registrations.submit');
    Route::post('registrations/{registration}/resubmit', 'resubmit')->whereNumber('registration')->name('registrations.resubmit');
});

// Antrean, detail, riwayat, dan keputusan (FR-M02-03, FR-M02-04 AC2).
Route::get('registrations', [RegistrationVerificationController::class, 'index'])->name('registrations.index');
Route::get('registrations/{registration}', [RegistrationVerificationController::class, 'show'])
    ->whereNumber('registration')->name('registrations.show');
Route::get('registrations/{registration}/history', [RegistrationVerificationController::class, 'history'])
    ->whereNumber('registration')->name('registrations.history');
Route::post('registrations/{registration}/verify', [RegistrationVerificationController::class, 'verify'])
    ->whereNumber('registration')->name('registrations.verify');
