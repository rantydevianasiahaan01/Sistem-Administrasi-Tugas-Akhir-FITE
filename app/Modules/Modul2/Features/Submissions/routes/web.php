<?php

declare(strict_types=1);

// Dimuat otomatis oleh Modul2ServiceProvider dengan stack middleware WEB dan prefiks nama 'm2.'.

use App\Modules\Modul2\Features\Submissions\Http\Controllers\CoordinatorApprovalPageController;
use App\Modules\Modul2\Features\Submissions\Http\Controllers\GroupSubmissionPageController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    // Halaman langsung mahasiswa (otomatis mendeteksi kelompok aktif mahasiswa yang login).
    Route::view('pengajuan-seminar-sidang', 'modul2-submissions::pages.student-submission')
        ->name('submissions.index');

    // Halaman Persetujuan Pembimbing 1 (F06.3 Layak/Siap Maju, F06.5 Penolakan Bercatatan, F06.6 Riwayat).
    Route::view('persetujuan-pembimbing', 'modul2-submissions::pages.supervisor-approval')
        ->name('submissions.approvals');

    // Halaman Approval Pengajuan Koordinator TA (F06.4). Nama & URI mengikuti Rancangan Route API v3 §10,
    // sehingga menu Koordinator 'Seminar & Sidang > Approval Pengajuan' dan prototipe Modul 1 otomatis memakai halaman ini.
    Route::get('pengajuan-sidang', CoordinatorApprovalPageController::class)
        ->name('submissions.queue');

    // Halaman spesifik kelompok sesuai Rancangan Route API Modul 2 §10 (Anggota, Pembimbing, Koordinator).
    Route::get('kelompok/{group}/pengajuan-sidang', GroupSubmissionPageController::class)
        ->whereNumber('group')
        ->name('submissions.group');
});
