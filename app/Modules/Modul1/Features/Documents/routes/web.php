<?php

declare(strict_types=1);

// Dimuat Modul1ServiceProvider dengan stack WEB dan prefiks nama m1. (Route API §9 "Halaman web M05").
// Fitur "Dokumen" dan "Similarity" di ruang kelompok (Workspace tahap c) terbuka otomatis karena rute ini ada.

use App\Modules\Modul1\Features\Documents\Http\Controllers\DocumentPageController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->controller(DocumentPageController::class)->prefix('kelompok/{group}')
    ->whereNumber('group')->name('groups.')->group(function () {
        Route::get('dokumen', 'index')->name('documents');
        Route::get('dokumen/{documentSubmission}', 'show')->whereNumber('documentSubmission')->name('documents.show');
        Route::get('similarity', 'similarity')->name('similarity');
    });

// Koordinator · Validasi Dokumen (Figma K10): putuskan hasil Turnitin & GenAI, formulir bimbingan, dan LA MoM.
// Menggantikan halaman prototipe dengan nama route yang sama (m1.validasi-dokumen.index).
Route::middleware(['auth', 'role:koordinator'])->group(fn () => Route::view('validasi-dokumen', 'modul1-documents::pages.validation')->name('validasi-dokumen.index'));
