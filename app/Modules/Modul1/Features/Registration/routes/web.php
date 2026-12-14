<?php

declare(strict_types=1);

// Dimuat Modul1ServiceProvider dengan stack WEB dan prefiks nama m1. (Route API §6 "Halaman web M02";
// §5 halaman syarat kelayakan). Hak akses diperiksa RegistrationPageController / komponen Livewire.

use App\Modules\Modul1\Features\Registration\Http\Controllers\RegistrationPageController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->controller(RegistrationPageController::class)->group(function () {
    Route::get('pendaftaran', 'form')->name('registration.form');
    Route::get('pendaftaran/riwayat', 'history')->name('registration.history');
    Route::get('verifikasi-kelayakan', 'queue')->name('registrations.queue');
    Route::get('verifikasi-kelayakan/{registration}', 'show')->whereNumber('registration')->name('registrations.show');
    Route::get('konfigurasi/syarat-kelayakan', 'eligibilityHome')->name('config.eligibility.home');
    Route::get('konfigurasi/{studyProgram}/{period}/syarat-kelayakan', 'eligibility')
        ->whereNumber(['studyProgram', 'period'])->name('config.eligibility');
});
