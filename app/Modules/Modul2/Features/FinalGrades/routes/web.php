<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function (): void {
    // Koordinator TA: daftar kelompok beserta kemajuan asesmen dan status nilainya (F10.1).
    Route::view('nilai-akhir', 'modul2-final-grades::pages.final-grades')->name('final-grades.index');

    // Koordinator TA: nilai akhir satu kelompok menurut kode resminya, mis. /nilai-akhir/TAIF-1 (F10.1).
    Route::get('nilai-akhir/{kelompok}', fn (string $kelompok) => view('modul2-final-grades::pages.final-grade-group', ['kelompok' => $kelompok]))
        ->name('final-grades.show');

    // Mahasiswa: nilai akhir dan grade tiap fase setelah dipublikasikan Koordinator (F10.4).
    Route::view('nilai-saya', 'modul2-final-grades::pages.student-final-grades')->name('final-grades.mine');
});
