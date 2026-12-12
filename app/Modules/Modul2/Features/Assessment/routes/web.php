<?php

declare(strict_types=1);

use App\Contracts\Modul1\Groups\GroupSummary;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function (): void {
    // Dosen penguji: daftar kelompok yang diuji beserta jadwal dan pintu masuk Ruang Ujian (F08.1 / F12.2).
    Route::view('asesmen/anak-penguji', 'modul2-assessment::pages.examined-groups')
        ->name('examination.index');

    // Dosen pembimbing: kelompok yang dibimbing beserta peran dan pintu masuk Ruang Ujian (temuan demo 17;
    // menggantikan prototipe m2-dsn-bimbingan pada URL yang sama).
    Route::view('asesmen/anak-bimbingan', 'modul2-assessment::pages.supervised-groups')
        ->name('supervision.index');

    // Ruang Ujian berdasarkan kelompok (akses pratinjau berkas sebelum/sesudah jadwal terbit — F08.1 / F06).
    Route::get('ruang-ujian/kelompok/{group}', fn (GroupSummary|int $group) => view('modul2-assessment::pages.exam-room-group', [
        'group' => $group instanceof GroupSummary ? $group->id : (int) $group,
    ]))
        ->whereNumber('group')
        ->name('exam-room.group');

    // Ruang Ujian per jadwal: berkas sidang (F08.1), daftar hadir (F08.2), lembar masukan (F08.3), berita acara (F08.6).
    Route::get('ruang-ujian/{schedule}', fn (int $schedule) => view('modul2-assessment::pages.exam-room', ['schedule' => $schedule]))
        ->whereNumber('schedule')
        ->name('exam-room.show');

    // Koordinator TA: daftar nilai terkunci dan pembukaan kunci dengan alasan (F08.9).
    Route::view('kunci-nilai', 'modul2-assessment::pages.score-locks')->name('score-locks.index');

    // BAAF: daftar hadir setiap jadwal terbit dan tautan rekaman sidang daring (F08.10). Tanpa menu sendiri di sidebar (Figma M08 › 121:2260).
    Route::view('daftar-hadir', 'modul2-assessment::pages.attendance-overview')->name('attendance.index');

    // Pihak terkait sidang (mahasiswa, pembimbing, penguji, Koordinator, BAAF): tautan Zoom dan rekaman sidang daring (F08.10).
    Route::get('sidang-daring/{schedule}', fn (int $schedule) => view('modul2-assessment::pages.online-session', ['schedule' => $schedule]))
        ->whereNumber('schedule')
        ->name('online-sessions.show');
});
