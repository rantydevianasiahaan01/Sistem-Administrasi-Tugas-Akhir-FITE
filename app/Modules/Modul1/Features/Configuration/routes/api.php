<?php

declare(strict_types=1);

// Fitur Configuration — Route API v3 §5. C = config/study-programs/{studyProgram},
// CP = C/periods/{period}. Prefix api/v1 + nama api.v1.m1. dipasang Modul1ServiceProvider.
// Otorisasi prodi di Form Request/ConfigurationScope (Koordinator prodi itu; BAAF lihat).

use App\Modules\Modul1\Features\Configuration\Http\Controllers\ProfileController;
use App\Modules\Modul1\Features\Configuration\Http\Controllers\StageController;
use Illuminate\Support\Facades\Route;

Route::prefix('config/study-programs/{studyProgram}')
    ->whereNumber('studyProgram')
    ->name('config.')
    ->group(function () {
        Route::get('profile', [ProfileController::class, 'show'])->name('profile.show');
        Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');

        Route::prefix('periods/{period}')->whereNumber('period')->group(function () {
            Route::get('stages', [StageController::class, 'index'])->name('stages.index');
            Route::post('stages', [StageController::class, 'store'])->name('stages.store');
            Route::put('stages/order', [StageController::class, 'reorder'])->name('stages.reorder');
            Route::put('stages/{stage}', [StageController::class, 'update'])->whereNumber('stage')->name('stages.update');
            Route::patch('stages/{stage}/status', [StageController::class, 'status'])->whereNumber('stage')->name('stages.status');
            Route::delete('stages/{stage}', [StageController::class, 'destroy'])->whereNumber('stage')->name('stages.destroy');
            Route::put('stages/{stage}/approval-steps', [StageController::class, 'approvalSteps'])
                ->whereNumber('stage')->name('stages.approval-steps');
        });
    });
