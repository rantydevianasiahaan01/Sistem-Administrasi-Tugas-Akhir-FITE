<?php

declare(strict_types=1);

// Dimuat Modul1ServiceProvider dengan stack API, prefix api/v1, nama api.v1.m1.
// Route API v3 §4.4 (FR-M00-08, FR-M00-13). Aturan pembuat/target di AnnouncementManager.

use App\Modules\Modul1\Features\Announcements\Http\Controllers\AnnouncementController;
use Illuminate\Support\Facades\Route;

Route::controller(AnnouncementController::class)->prefix('announcements')->name('announcements.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->name('store');
    Route::get('{announcement}', 'show')->whereNumber('announcement')->name('show');
    Route::put('{announcement}', 'update')->whereNumber('announcement')->name('update');
    Route::delete('{announcement}', 'destroy')->whereNumber('announcement')->name('destroy');
    Route::post('{announcement}/publish', 'publish')->whereNumber('announcement')->name('publish');
    Route::post('{announcement}/pin', 'pin')->whereNumber('announcement')->name('pin');
    Route::post('{announcement}/attachments', 'attach')->whereNumber('announcement')
        ->middleware('throttle:uploads')->name('attachments.store');
    Route::delete('{announcement}/attachments/{file}', 'detach')->whereNumber(['announcement', 'file'])
        ->name('attachments.destroy');
});
