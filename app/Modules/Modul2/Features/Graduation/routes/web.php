<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

// Gembok "requires=kelompok" (EnsureStudentGrouped) dipasang otomatis dari config modul1.menu.mahasiswa.
Route::middleware(['auth', 'role:mahasiswa'])->group(function (): void {
    // Mahasiswa: checklist artefak akhir prodi, unggah, dan kirim ke pembimbing (F11.1). ?simulasi= hanya local/testing.
    Route::view('artefak-akhir', 'modul2-graduation::pages.student-artifacts')->name('artifacts.mine');

    // Mahasiswa: STMS, SKL, status yudisium, serta arsip & repositori (F11.3–F11.5). ?simulasi= hanya local/testing.
    Route::view('kelulusan-saya', 'modul2-graduation::pages.student-graduation')->name('graduation.mine');
});

// BAAF (lintas seluruh prodi FITE), menu Kelulusan. URI mengikuti Rancangan Route API v3 (prototipe Modul 1).
Route::middleware(['auth', 'role:baaf'])->group(function (): void {
    // Verifikasi artefak akhir setelah disetujui Pembimbing 1. ?simulasi= hanya local/testing.
    Route::view('kelulusan', 'modul2-graduation::pages.baaf-artifacts')->name('graduation.index');

    // Penerbitan STMS & SKL per mahasiswa, siap yudisium, dan pencatatan Arsip Digital. ?simulasi= hanya local/testing.
    Route::view('kelulusan/surat', 'modul2-graduation::pages.baaf-letters')->name('graduation.letters');
});
