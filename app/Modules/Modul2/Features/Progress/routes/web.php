<?php

declare(strict_types=1);

// Dimuat otomatis oleh Modul2ServiceProvider dengan stack middleware WEB dan prefiks nama 'm2.'.

use App\Modules\Modul2\Features\Progress\Http\Controllers\AssessmentOverviewController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:mahasiswa|dosen|koordinator|baaf'])->group(function () {
    // Ringkasan Asesmen: Dashboard BAAF asli (Figma B04); peran lain sementara memakai tampilan prototipe Modul 1.
    Route::get('ringkasan-asesmen', AssessmentOverviewController::class)->name('overview');
});

// Monitoring & Statistik Koordinator TA (F12.6, Figma K16).
Route::middleware(['auth', 'role:koordinator'])->group(function () {
    Route::view('laporan', 'modul2-progress::pages.statistics')->name('reports');
});
