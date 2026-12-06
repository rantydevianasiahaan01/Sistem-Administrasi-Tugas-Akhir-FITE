<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function (): void {
    // Mahasiswa: unggah revisi dan tanggapan (F09.2).
    Route::view('revisi', 'modul2-revisions::pages.student-revision')->name('revisions.index');

    // Dosen penguji dan pembimbing: setujui atau kembalikan revisi (F09.3).
    Route::view('persetujuan-revisi', 'modul2-revisions::pages.lecturer-revision-approval')->name('revisions.approvals');
});
