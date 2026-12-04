<?php

declare(strict_types=1);

// Fitur Grading — Route API v3 §5 (FR-M01-06). Prefix api/v1 + nama api.v1.m1. dipasang
// Modul1ServiceProvider. CP = config/study-programs/{studyProgram}/periods/{period}.
// FR-M01-07 (`CP/grade-scale`) menyusul di Sprint 6.

use App\Modules\Modul1\Features\Grading\Http\Controllers\AssessmentComponentController;
use Illuminate\Support\Facades\Route;

Route::prefix('config/study-programs/{studyProgram}/periods/{period}/stages/{stage}/assessment-components')
    ->whereNumber(['studyProgram', 'period', 'stage'])
    ->controller(AssessmentComponentController::class)
    ->name('config.assessment-components.')
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::put('/', 'update')->name('update');
    });
