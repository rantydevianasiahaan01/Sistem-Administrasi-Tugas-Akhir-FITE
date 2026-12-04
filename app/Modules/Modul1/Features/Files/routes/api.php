<?php

declare(strict_types=1);

// Dimuat Modul1ServiceProvider dengan stack API, prefix api/v1, nama api.v1.m1.
// Route API v3 §4.4 (FR-M00-05, FR-M05-06). Hak akses lewat FileAccessResolver fitur pemilik file.

use App\Modules\Modul1\Features\Files\Http\Controllers\FileController;
use Illuminate\Support\Facades\Route;

Route::controller(FileController::class)->prefix('files/{file}')->whereNumber('file')->name('files.')->group(function () {
    Route::get('/', 'show')->name('show');
    Route::post('download-url', 'downloadUrl')->name('download-url');
    Route::post('preview-url', 'previewUrl')->name('preview-url');
});
