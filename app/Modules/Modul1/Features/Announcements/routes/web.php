<?php

declare(strict_types=1);

// Dimuat Modul1ServiceProvider dengan stack WEB dan prefiks nama m1.
// /pengumuman: Koordinator TA & BAAF melihat halaman kelola; Mahasiswa & Dosen melihat daftar.
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::view('pengumuman', 'modul1-announcements::pages.index')->name('pengumuman.index');
});
