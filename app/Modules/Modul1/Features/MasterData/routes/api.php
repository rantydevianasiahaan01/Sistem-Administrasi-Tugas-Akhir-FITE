<?php

declare(strict_types=1);

// Dimuat Modul1ServiceProvider dengan stack API, prefix api/v1, nama api.v1.m1.
// Route API v3 §4.3 (FR-M00-04). Hak akses lewat Policy (Koordinator prodinya, BAAF).

use App\Modules\Modul1\Features\MasterData\Http\Controllers\AcademicPeriodController;
use App\Modules\Modul1\Features\MasterData\Http\Controllers\RoomController;
use App\Modules\Modul1\Features\MasterData\Http\Controllers\StudyProgramController;
use Illuminate\Support\Facades\Route;

Route::get('study-programs', [StudyProgramController::class, 'index'])->name('study-programs.index');

Route::controller(AcademicPeriodController::class)->prefix('academic-periods')->name('academic-periods.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->name('store');
    Route::get('{period}', 'show')->whereNumber('period')->name('show');
    Route::put('{period}', 'update')->whereNumber('period')->name('update');
    Route::delete('{period}', 'destroy')->whereNumber('period')->name('destroy');
    Route::post('{period}/activate', 'activate')->whereNumber('period')->name('activate');
    Route::post('{period}/deactivate', 'deactivate')->whereNumber('period')->name('deactivate');
});

Route::controller(RoomController::class)->prefix('rooms')->name('rooms.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->name('store');
    Route::put('{room}', 'update')->whereNumber('room')->name('update');
    Route::delete('{room}', 'destroy')->whereNumber('room')->name('destroy');
    Route::patch('{room}/status', 'updateStatus')->whereNumber('room')->name('status');
});
