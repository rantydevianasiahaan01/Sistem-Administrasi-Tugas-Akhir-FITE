<?php

declare(strict_types=1);

// Fitur Configuration — Route API v3 §5 dan §8.3. C = config/study-programs/{studyProgram},
// CP = C/periods/{period}. Prefix api/v1 + nama api.v1.m1. dipasang Modul1ServiceProvider.
// Otorisasi prodi di Form Request/ConfigurationScope (Koordinator prodi itu; BAAF lihat).

use App\Modules\Modul1\Features\Configuration\Http\Controllers\CopyConfigController;
use App\Modules\Modul1\Features\Configuration\Http\Controllers\FormTemplateController;
use App\Modules\Modul1\Features\Configuration\Http\Controllers\ProfileController;
use App\Modules\Modul1\Features\Configuration\Http\Controllers\RequiredDocumentController;
use App\Modules\Modul1\Features\Configuration\Http\Controllers\StageController;
use Illuminate\Support\Facades\Route;

Route::prefix('config/study-programs/{studyProgram}')
    ->whereNumber('studyProgram')
    ->name('config.')
    ->group(function () {
        Route::get('profile', [ProfileController::class, 'show'])->name('profile.show');
        Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');

        Route::prefix('periods/{period}')->whereNumber('period')->group(function () {
            Route::post('copy-config', CopyConfigController::class)->name('copy-config');
            Route::get('stages', [StageController::class, 'index'])->name('stages.index');
            Route::post('stages', [StageController::class, 'store'])->name('stages.store');
            Route::put('stages/order', [StageController::class, 'reorder'])->name('stages.reorder');
            Route::put('stages/{stage}', [StageController::class, 'update'])->whereNumber('stage')->name('stages.update');
            Route::patch('stages/{stage}/status', [StageController::class, 'status'])->whereNumber('stage')->name('stages.status');
            Route::delete('stages/{stage}', [StageController::class, 'destroy'])->whereNumber('stage')->name('stages.destroy');
            Route::put('stages/{stage}/approval-steps', [StageController::class, 'approvalSteps'])
                ->whereNumber('stage')->name('stages.approval-steps');

            // Dokumen wajib per tahap (FR-M01-04).
            Route::controller(RequiredDocumentController::class)->name('required-documents.')->group(function () {
                Route::get('required-documents', 'indexPeriod')->name('period');
                Route::get('stages/{stage}/required-documents', 'index')->whereNumber('stage')->name('index');
                Route::post('stages/{stage}/required-documents', 'store')->whereNumber('stage')->name('store');
                Route::put('required-documents/{requiredDocument}', 'update')->whereNumber('requiredDocument')->name('update');
                Route::delete('required-documents/{requiredDocument}', 'destroy')->whereNumber('requiredDocument')->name('destroy');
            });

            // Template form resmi: kelola (FR-M04-10 AC2–AC3).
            Route::get('form-templates', [FormTemplateController::class, 'indexConfig'])->name('form-templates.index');
            Route::post('form-templates', [FormTemplateController::class, 'store'])
                ->middleware('throttle:uploads')->name('form-templates.store');
        });
    });

// Template form resmi: pakai (FR-M04-10 AC1, AC4; Route API §8.3).
Route::get('form-templates', [FormTemplateController::class, 'index'])->name('form-templates.index');
Route::post('form-templates/{formTemplate}/download-url', [FormTemplateController::class, 'downloadUrl'])
    ->whereNumber('formTemplate')->name('form-templates.download-url');
