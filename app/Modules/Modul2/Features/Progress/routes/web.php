<?php

declare(strict_types=1);

// Dimuat otomatis oleh Modul2ServiceProvider dengan stack middleware WEB dan prefiks nama 'm2.'.

use App\Modules\Modul2\Features\Progress\Http\Controllers\AssessmentOverviewController;
use App\Modules\Modul2\Features\Progress\Http\Controllers\ExportPageController;
use App\Modules\Modul2\Features\Progress\Http\Controllers\RecapExportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:mahasiswa|dosen|koordinator|baaf'])->group(function () {
    // Ringkasan Asesmen: Dashboard BAAF asli (Figma B04); peran lain sementara memakai tampilan prototipe Modul 1.
    Route::get('ringkasan-asesmen', AssessmentOverviewController::class)->name('overview');
});

// Ekspor (F12.4): BAAF mengekspor rekap TA dan jadwal tanpa nilai (Figma B11); Koordinator melihat Ekspor Rekap & Nilai (K17).
Route::middleware(['auth', 'role:koordinator|baaf'])->group(function () {
    Route::get('ekspor', ExportPageController::class)->name('exports.index');
    Route::get('ekspor/unduh', RecapExportController::class)->name('exports.download');
});

// Monitoring & Statistik Koordinator TA (F12.6, Figma K16).
Route::middleware(['auth', 'role:koordinator'])->group(function () {
    Route::view('laporan', 'modul2-progress::pages.statistics')->name('reports');
});
