<?php

declare(strict_types=1);

// Konfigurasi penilaian (Route API §5 Halaman web M01). Dimuat Modul1ServiceProvider (stack WEB, prefiks nama m1.).

use App\Modules\Modul1\Features\Grading\Http\Controllers\GradingPageController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->controller(GradingPageController::class)->group(function () {
    Route::get('konfigurasi/penilaian', 'home')->name('config.grading.home');
    Route::get('konfigurasi/{studyProgram}/{period}/penilaian', 'show')->whereNumber(['studyProgram', 'period'])->name('config.grading');
});
