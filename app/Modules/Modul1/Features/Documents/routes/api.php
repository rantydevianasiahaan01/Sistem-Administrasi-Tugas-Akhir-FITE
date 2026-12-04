<?php

declare(strict_types=1);

// Dimuat Modul1ServiceProvider dengan stack API, prefix api/v1, nama api.v1.m1.
// Route API v3 §9 (FR-M05-01, -03, -04). {group} → GroupSummary (binding Grouping §2.5).

use App\Modules\Modul1\Features\Documents\Http\Controllers\DocumentController;
use Illuminate\Support\Facades\Route;

Route::controller(DocumentController::class)->group(function () {
    Route::get('groups/{group}/stages/{stage}/documents', 'index')->whereNumber(['group', 'stage'])->name('groups.documents.index');
    Route::post('groups/{group}/stages/{stage}/documents', 'store')->whereNumber(['group', 'stage'])
        ->middleware('throttle:uploads')->name('groups.documents.store');

    Route::get('document-submissions/{documentSubmission}', 'show')->whereNumber('documentSubmission')->name('document-submissions.show');
    Route::get('document-submissions/{documentSubmission}/reviews', 'reviews')->whereNumber('documentSubmission')->name('document-submissions.reviews.index');
    Route::post('document-submissions/{documentSubmission}/reviews', 'review')->whereNumber('documentSubmission')->name('document-submissions.reviews.store');

    Route::get('groups/{group}/similarity-checks', 'similarity')->whereNumber('group')->name('groups.similarity-checks.index');
    Route::post('groups/{group}/similarity-checks', 'storeSimilarity')->whereNumber('group')
        ->middleware('throttle:uploads')->name('groups.similarity-checks.store');
    Route::post('similarity-checks/{similarityCheck}/validate', 'validateSimilarity')->whereNumber('similarityCheck')
        ->name('similarity-checks.validate');
});
