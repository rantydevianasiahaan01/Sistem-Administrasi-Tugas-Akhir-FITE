<?php

declare(strict_types=1);

// Halaman web M04 LA mingguan (Route API §8). Dimuat Modul1ServiceProvider (stack WEB, prefiks nama m1.).

use App\Modules\Modul1\Features\WeeklyReports\Http\Controllers\WeeklyReportPageController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->controller(WeeklyReportPageController::class)->group(function () {
    Route::get('kelompok/{group}/la', 'index')->whereNumber('group')->name('groups.weekly-reports');
    Route::get('kelompok/{group}/la/{weeklyReport}', 'show')->whereNumber(['group', 'weeklyReport'])->name('groups.weekly-reports.show');
});
