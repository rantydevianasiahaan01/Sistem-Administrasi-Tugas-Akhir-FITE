<?php

declare(strict_types=1);

// Dimuat otomatis oleh Modul2ServiceProvider dengan stack middleware WEB dan prefiks nama 'm2.'.

use App\Modules\Modul2\Features\Submissions\Http\Controllers\GroupSubmissionPageController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    // Halaman langsung mahasiswa (otomatis mendeteksi kelompok aktif mahasiswa yang login).
    Route::view('pengajuan-seminar-sidang', 'modul2-submissions::pages.student-submission')
        ->name('submissions.index');

    // Halaman spesifik kelompok sesuai Rancangan Route API Modul 2 §10 (Anggota, Pembimbing, Koordinator).
    Route::get('kelompok/{group}/pengajuan-sidang', GroupSubmissionPageController::class)
        ->whereNumber('group')
        ->name('submissions.group');
});
