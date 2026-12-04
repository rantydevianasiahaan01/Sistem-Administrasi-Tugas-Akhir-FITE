<?php

declare(strict_types=1);

// Konfigurasi Prodi (Figma K19, FR-M01-01, -02). Dimuat dengan stack WEB dan prefiks nama m1.
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:koordinator'])->group(function () {
    Route::view('konfigurasi', 'modul1-configuration::pages.index')->name('konfigurasi.index');
});
