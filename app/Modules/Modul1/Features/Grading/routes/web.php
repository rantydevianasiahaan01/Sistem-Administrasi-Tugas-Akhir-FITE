<?php

declare(strict_types=1);

// Dimuat Modul1ServiceProvider dengan stack WEB dan prefiks nama m1. (Route API v3 §5 "Halaman web M01").
// Hak akses diperiksa GradingPageController dan komponen Livewire.

use App\Modules\Modul1\Features\Grading\Http\Controllers\GradingPageController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->controller(GradingPageController::class)->prefix('konfigurasi')->name('config.')->group(function () {
    Route::get('penilaian', 'assessmentHome')->name('assessment.home');
    Route::get('skala-nilai', 'gradeScaleHome')->name('grade-scale.home');
    Route::get('{studyProgram}/{period}/penilaian', 'assessment')
        ->whereNumber(['studyProgram', 'period'])->name('assessment');
    Route::get('{studyProgram}/{period}/skala-nilai', 'gradeScale')
        ->whereNumber(['studyProgram', 'period'])->name('grade-scale');
});
