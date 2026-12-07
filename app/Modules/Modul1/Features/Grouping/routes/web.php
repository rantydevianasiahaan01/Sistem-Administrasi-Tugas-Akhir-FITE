<?php

declare(strict_types=1);

// Dimuat Modul1ServiceProvider dengan stack WEB dan prefiks nama m1. (Route API §7, halaman web M03).
// /kelompok/{group} (ruang kelompok) milik fitur Workspace.

use App\Modules\Modul1\Features\Grouping\Http\Controllers\LecturerGroupsController;
use App\Modules\Modul1\Features\Grouping\Http\Controllers\SupervisorSkController;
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

// Data SK Pembimbing (FR-M03-07): pratinjau + unduh .xlsx untuk Koordinator dan BAAF.
// Halaman memakai nama menu `m1.dokumen-resmi.index` (config/modul1.php) supaya halaman prototipe
// dengan URI yang sama tidak didaftarkan dan menimpanya (M29).
Route::middleware('auth')->controller(SupervisorSkController::class)->prefix('sk-pembimbing')->group(function () {
    Route::get('/', 'page')->name('dokumen-resmi.index');
    Route::get('unduh', 'download')->name('supervisors.sk.download');
});

// Pengajuan perubahan kelompok (FR-M03-09): keputusan Koordinator. Menggantikan prototipe m1.perubahan.index.
Route::middleware(['auth', 'role:koordinator'])->group(fn () => Route::view('pengajuan-perubahan', 'modul1-grouping::pages.change-requests')->name('perubahan.index'));
