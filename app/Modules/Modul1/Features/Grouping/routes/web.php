<?php

declare(strict_types=1);

// Dimuat Modul1ServiceProvider dengan stack WEB dan prefiks nama m1. (Route API §7, halaman web M03).
// /kelompok/{group} (ruang kelompok) milik fitur Workspace.

use App\Modules\Modul1\Features\Grouping\Http\Controllers\LecturerGroupsController;
use App\Modules\Modul1\Features\Grouping\Http\Controllers\SupervisorSkExportController;
use App\Modules\Modul1\Features\Grouping\Models\Group;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('kelompok')->name('groups.')->group(function () {
    Route::view('/', 'modul1-grouping::pages.index')->can('viewAny', Group::class)->name('index');
    Route::view('buat', 'modul1-grouping::pages.create')->can('create', Group::class)->name('create');
});

// Anak bimbingan (FR-M03-12) dan Anak penguji (FR-M03-13, baca saja) untuk akun Dosen.
Route::middleware('auth')->controller(LecturerGroupsController::class)->name('lecturer.')->group(function () {
    Route::get('anak-bimbingan', 'supervisedPage')->name('supervised');
    Route::get('anak-penguji', 'examinedPage')->name('examined');
});

// Data SK Pembimbing (FR-M03-07): halaman Koordinator/BAAF + ekspor .xlsx. Menggantikan prototipe m1.dokumen-resmi.index.
Route::middleware(['auth', 'role:koordinator|baaf'])->group(function () {
    Route::view('sk-pembimbing', 'modul1-grouping::pages.supervisor-sk')->name('dokumen-resmi.index');
    Route::get('exports/supervisor-sk', SupervisorSkExportController::class)->name('exports.supervisor-sk');
});

// Pengajuan perubahan kelompok (FR-M03-09): keputusan Koordinator. Menggantikan prototipe m1.perubahan.index.
Route::middleware(['auth', 'role:koordinator'])->group(fn () => Route::view('pengajuan-perubahan', 'modul1-grouping::pages.change-requests')->name('perubahan.index'));
