<?php

use App\Modul1\Http\Controllers\ProfilController;
use App\Modul1\Http\Middleware\WajibGantiKataSandi;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes Modul 1 (Kelompok 4 / Tim A)
|--------------------------------------------------------------------------
|
| Di-require dari routes/web.php di dalam grup middleware ['auth', 'verified'],
| prefix 'modul1' dan nama 'modul1.'.
|
*/

// T4-28: ganti kata sandi sementara (S2). Tidak memakai WajibGantiKataSandi.
Route::get('kata-sandi-awal', [ProfilController::class, 'showGantiAwal'])->name('kata-sandi-awal');
Route::put('kata-sandi-awal', [ProfilController::class, 'updateGantiAwal'])
    ->middleware('throttle:6,1')
    ->name('kata-sandi-awal.update');

Route::middleware(WajibGantiKataSandi::class)->group(function () {
    // T4-25: katalog komponen UI.
    Route::view('komponen', 'modul1.komponen')->name('komponen');

    // T4-28: Profil Saya dan Ubah kata sandi.
    Route::get('profil', [ProfilController::class, 'show'])->name('profil');
    Route::put('profil/kata-sandi', [ProfilController::class, 'updatePassword'])
        ->middleware('throttle:6,1')
        ->name('profil.kata-sandi');
});
