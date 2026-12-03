<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

// Dimuat Modul1ServiceProvider dengan middleware WEB dan prefiks nama 'm1.'.
// Porting dari routes/modul1.php branch feat/layout-modul1 (S-9.2).

Route::middleware('auth')->group(function () {
    // Beranda per peran (M00-14). Isi masih data contoh (BerandaDemo).
    Route::view('dashboard', 'modul1-dashboard::index')->name('dashboard');

    // Katalog komponen UI (T4-25) untuk review desain; hanya di lokal.
    if (app()->environment('local')) {
        Route::view('komponen', 'modul1-dashboard::komponen')->name('komponen');
    }
});
