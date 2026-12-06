<?php

declare(strict_types=1);

// Halaman web M05 (Route API §9 "Halaman web M05"). Dimuat Modul1ServiceProvider (stack WEB, prefiks nama m1.).
// Penguji melihat dokumen (baca saja); Turnitin & GenAI hanya anggota, pembimbing, dan Koordinator.

use App\Modules\Modul1\Features\Documents\Http\Controllers\DocumentPageController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('kelompok/{group}/dokumen', DocumentPageController::class)->whereNumber('group')->name('groups.documents');
    Route::get('kelompok/{group}/similarity', DocumentPageController::class)->whereNumber('group')->name('groups.similarity');
    // Koordinator · Validasi Dokumen (menggantikan prototipe Figma K10, nama route menu tetap).
    Route::view('validasi-dokumen', 'modul1-documents::pages.validation')->middleware('role:koordinator')->name('validasi-dokumen.index');
});
