<?php

declare(strict_types=1);

// Fitur Timeline — Route API v3 §5 (FR-M01-03). Prefix api/v1 + nama api.v1.m1. dipasang
// Modul1ServiceProvider. CP = config/study-programs/{studyProgram}/periods/{period}.

use App\Modules\Modul1\Features\Timeline\Http\Controllers\TimelineController;
use Illuminate\Support\Facades\Route;

Route::prefix('config/study-programs/{studyProgram}/periods/{period}/timeline')
    ->whereNumber(['studyProgram', 'period'])
    ->name('timeline.')
    ->group(function () {
        Route::get('/', [TimelineController::class, 'show'])->name('show');
        Route::post('activities', [TimelineController::class, 'store'])->name('activities.store');
        Route::put('activities/{activity}', [TimelineController::class, 'update'])->whereNumber('activity')->name('activities.update');
        Route::delete('activities/{activity}', [TimelineController::class, 'destroy'])->whereNumber('activity')->name('activities.destroy');
        Route::post('import', [TimelineController::class, 'import'])->middleware('throttle:imports')->name('import');
    });

Route::get('config/timeline-import-template', [TimelineController::class, 'template'])->name('timeline.template');
Route::get('timelines', [TimelineController::class, 'all'])->name('timelines.index');
Route::get('timeline', [TimelineController::class, 'mine'])->name('timeline.mine');
