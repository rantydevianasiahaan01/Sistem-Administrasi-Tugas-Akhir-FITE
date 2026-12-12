<?php

declare(strict_types=1);

// Koordinator: Pemantauan (FR-M04-08, Figma K08) dan Validasi MoM & LA (Figma K09). Menggantikan halaman prototipe
// dengan nama route yang sama (m1.monitoring.index, m1.validasi-mom.index).

use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:koordinator'])->group(function () {
    Route::view('pemantauan-bimbingan', 'modul1-monitoring::pages.monitoring')->name('monitoring.index');
    Route::view('validasi-mom', 'modul1-monitoring::pages.queue')->name('validasi-mom.index');
});
