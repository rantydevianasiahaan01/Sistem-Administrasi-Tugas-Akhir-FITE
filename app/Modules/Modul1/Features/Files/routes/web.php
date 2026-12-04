<?php

declare(strict_types=1);

// Dimuat Modul1ServiceProvider dengan stack WEB dan prefiks nama m1. (Route API §4.4, §4.6).
// URL dibuat FileAccessService::downloadUrl/previewUrl (signed, 5 menit; BR-42).
// Signature salah/kedaluwarsa = 403 (middleware `signed`).

use App\Modules\Modul1\Features\Files\Http\Controllers\FileDownloadController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'signed'])->controller(FileDownloadController::class)
    ->prefix('file/{file}')->whereNumber('file')->name('files.')->group(function () {
        Route::get('unduh', 'download')->name('download');
        Route::get('pratinjau', 'preview')->name('preview');
    });
