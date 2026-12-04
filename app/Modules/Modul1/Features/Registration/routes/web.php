<?php

declare(strict_types=1);

// Pendaftaran TA (FR-M02-01…04). Dimuat dengan stack WEB dan prefiks nama m1.
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::view('pendaftaran', 'modul1-registration::pages.student')->middleware('role:mahasiswa')->name('pendaftaran.index');
    Route::view('verifikasi-pendaftaran', 'modul1-registration::pages.queue')->middleware('role:koordinator')->name('verifikasi.index');
    Route::view('pendaftaran-ta', 'modul1-registration::pages.queue')->middleware('role:baaf')->name('baaf-verifikasi.index');
});
