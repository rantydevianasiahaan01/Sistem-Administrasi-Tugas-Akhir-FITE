<?php

declare(strict_types=1);

// Fitur Registration — verifikasi kelayakan (Route API v3 §6; FR-M02-03; T4-37).
// Rute mahasiswa (draf, bukti, submit, resubmit, history) dikerjakan pada tugas M02 lain.

use App\Modules\Modul1\Features\Registration\Http\Controllers\RegistrationVerificationController;
use App\Modules\Modul1\Features\Registration\Models\TaRegistration;
use Illuminate\Support\Facades\Route;

Route::bind('registration', fn (string $value) => TaRegistration::query()->findOrFail((int) $value));

Route::get('registrations', [RegistrationVerificationController::class, 'index'])->name('registrations.index');
Route::get('registrations/{registration}', [RegistrationVerificationController::class, 'show'])
    ->whereNumber('registration')->name('registrations.show');
Route::post('registrations/{registration}/verify', [RegistrationVerificationController::class, 'verify'])
    ->whereNumber('registration')->name('registrations.verify');
