<?php

declare(strict_types=1);

use App\Modules\Modul1\Features\Dashboard\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

// Dimuat Modul1ServiceProvider dengan middleware WEB dan prefiks nama 'm1.'.
// Route API v3 §4.6: `/` dan `/beranda` → Beranda (route m1.dashboard).

Route::middleware('auth')->group(function () {
    // Beranda per peran (M00-14), data asli dari DashboardBuilder.
    Route::get('dashboard', [DashboardController::class, 'page'])->name('dashboard');
    Route::redirect('beranda', '/dashboard')->name('beranda');

    // Katalog komponen UI (T4-25) untuk review desain; hanya di lokal.
    if (app()->environment('local')) {
        Route::view('komponen', 'modul1-dashboard::komponen')->name('komponen');
    }
});
