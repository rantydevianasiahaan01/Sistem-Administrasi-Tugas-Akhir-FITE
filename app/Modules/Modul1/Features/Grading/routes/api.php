<?php

declare(strict_types=1);

// Fitur Grading — Route API v3 §5 (FR-M01-06, FR-M01-07). Prefix api/v1 + nama api.v1.m1. dipasang
// Modul1ServiceProvider. CP = config/study-programs/{studyProgram}/periods/{period}.

use App\Modules\Modul1\Features\Grading\Http\Controllers\AssessmentComponentController;
use App\Modules\Modul1\Features\Grading\Http\Controllers\GradeScaleController;
use Illuminate\Support\Facades\Route;

Route::prefix('config/study-programs/{studyProgram}/periods/{period}')
    ->whereNumber(['studyProgram', 'period'])
    ->name('config.')
    ->group(function () {
        // Komponen penilaian per tahap (FR-M01-06).
        Route::controller(AssessmentComponentController::class)
            ->prefix('stages/{stage}/assessment-components')->whereNumber('stage')
            ->name('assessment-components.')
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::put('/', 'update')->name('update');
            });

        // Skala nilai + klasifikasi hasil (FR-M01-07).
        Route::get('grade-scale', [GradeScaleController::class, 'show'])->name('grade-scale.show');
        Route::put('grade-scale', [GradeScaleController::class, 'update'])->name('grade-scale.update');
    });
