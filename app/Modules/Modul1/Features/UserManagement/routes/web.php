<?php

declare(strict_types=1);

// Fitur UserManagement — halaman web Kelola Akun (Route API v3 §4.6, FR-M00-03).
// Dimuat Modul1ServiceProvider dengan stack WEB dan prefiks nama m1., sehingga nama route
// menjadi m1.akun.* (dipakai menu BAAF di config/modul1.php). Hak akses dicek lagi di tiap
// aksi komponen Livewire lewat UserManagementPolicy.
// Desain: Figma "figma-proyek" › 04 · BAAF FITE › B02 · BAAF · Kelola Akun (+ modal B02_01–B02_05).

use App\Models\User;
use App\Modules\Modul1\Features\UserManagement\Http\Controllers\UserImportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:baaf'])->prefix('kelola/akun')->name('akun.')->group(function () {
    Route::view('/', 'modul1-user-management::pages.index')
        ->can('viewAny', User::class)->name('index');

    // Unduhan memakai controller API yang sama (otorisasi dan aturan R9 sudah di sana).
    Route::get('templat-impor', [UserImportController::class, 'template'])->name('import-template');
    Route::get('impor/{userImport}/kata-sandi', [UserImportController::class, 'credentials'])
        ->whereNumber('userImport')->name('import-credentials');
});
