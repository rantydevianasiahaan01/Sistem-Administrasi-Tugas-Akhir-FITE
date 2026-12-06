<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function (): void {
    // Ruang Ujian per jadwal: daftar hadir (F08.2), lembar masukan (F08.3), berita acara (F08.6).
    Route::get('ruang-ujian/{schedule}', fn (int $schedule) => view('modul2-assessment::pages.exam-room', ['schedule' => $schedule]))
        ->whereNumber('schedule')
        ->name('exam-room.show');

    // Koordinator TA: daftar nilai terkunci dan pembukaan kunci dengan alasan (F08.9).
    Route::view('kunci-nilai', 'modul2-assessment::pages.score-locks')->name('score-locks.index');
});
