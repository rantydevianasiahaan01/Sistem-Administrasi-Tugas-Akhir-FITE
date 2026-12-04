<?php

declare(strict_types=1);

/*
| Halaman PROTOTIPE Modul 1 (tampilan dari Figma "figma-proyek", data contoh, tanpa backend).
|
| - Hanya didaftarkan bila config('modul1.prototype_pages') = true (env MODUL1_PROTOTYPE_PAGES).
| - Didaftarkan setelah aplikasi selesai boot dan HANYA bila nama route-nya belum dipakai fitur asli.
|   Jadi begitu fitur asli (mis. Announcements) mendaftarkan `m1.announcements.index`, halaman
|   prototipe di sini otomatis tidak dipakai lagi. Hapus barisnya bila sudah tidak perlu.
| - Nama route sama dengan menu sidebar (config/modul1.php > menu).
*/

use App\Modules\Modul1\Modul1ServiceProvider;
use App\Modules\Modul2\Modul2ServiceProvider;
use Illuminate\Support\Facades\Route;

app()->booted(function () {
    if (! config('modul1.prototype_pages', true)) {
        return;
    }

    $semua = 'mahasiswa|dosen|koordinator|baaf';

    // nama route (tanpa m1.) => [URI, view, peran]
    $pages = [
        // Bersama
        'timeline.index' => ['timeline', 'timeline', $semua],
        // Mahasiswa
        // Dosen
        'topik.index' => ['topik-saya', 'dosen-topik', 'dosen'],
        // Koordinator TA
        'topik-dosen.index' => ['topik-dosen', 'koordinator-topik-dosen', 'koordinator'],
        'perubahan.index' => ['pengajuan-perubahan', 'koordinator-perubahan', 'koordinator'],
        'monitoring.index' => ['pemantauan-bimbingan', 'koordinator-pemantauan', 'koordinator'],
        'validasi-mom.index' => ['validasi-mom', 'koordinator-validasi-mom', 'koordinator'],
        'validasi-dokumen.index' => ['validasi-dokumen', 'koordinator-validasi-dokumen', 'koordinator'],
        // BAAF
        'dokumen-resmi.index' => ['sk-pembimbing', 'baaf-sk-pembimbing', 'baaf'],
    ];

    // Modul 2 (milik Kelompok 5): nama route dan URL mengikuti docs/Rancangan_Route_API_Modul1_Modul2_v3.md
    // (Halaman web M06–M12). Begitu Kelompok 5 mendaftarkan nama yang sama, halaman ini otomatis tidak dipakai.
    // nama route (tanpa m2.) => [URI, view, peran]
    $m2 = [
        // Figma revisi HTML v6: BAAF tidak memverifikasi berkas pengajuan dan tidak melihat nilai.
        'submissions.queue' => ['pengajuan-sidang', 'm2-pengajuan-sidang', 'dosen|koordinator'],
        'examiners.index' => ['penetapan-penguji', 'koordinator-penguji', 'koordinator'],
        'schedules.index' => ['jadwal-sidang', 'm2-jadwal-sidang', $semua],
        'sessions.scores' => ['jadwal-sidang/{assessmentSchedule}/nilai', 'm2-lembar-nilai', 'dosen|koordinator'],
        'revisions.overdue' => ['pemantauan/revisi', 'm2-revisi', 'koordinator'],
        'final-grades.index' => ['nilai-akhir', 'm2-nilai-akhir', 'koordinator'],
        'final-grades.mine' => ['nilai-saya', 'm2-nilai-saya', 'mahasiswa'],
        'graduation.index' => ['kelulusan', 'm2-kelulusan', 'koordinator|baaf'],
        'repository' => ['repositori', 'm2-repositori', $semua],
        'reports' => ['laporan', 'm2-laporan', 'koordinator|baaf'],
        // Halaman BAAF dari Figma "PERUBAHAN · HTML v6"; nama route usulan (belum ada di rancangan route Kelompok 5).
        'overview' => ['ringkasan-asesmen', 'm2-baaf-ringkasan', 'baaf'],
        'graduation.letters' => ['kelulusan/surat', 'm2-baaf-surat', 'baaf'],
        'graduation.archive' => ['kelulusan/arsip', 'm2-baaf-arsip', 'baaf'],
        'exports.index' => ['ekspor', 'm2-ekspor', 'baaf'],
    ];

    // Nama route yang ditambahkan lewat ->name() baru terbaca Route::has() setelah lookup disegarkan.
    app('router')->getRoutes()->refreshNameLookups();

    Route::middleware([...Modul1ServiceProvider::WEB, 'auth'])->name('m1.')->group(function () use ($pages) {
        foreach ($pages as $name => [$uri, $view, $roles]) {
            if (Route::has("m1.$name")) {
                continue; // fitur asli sudah ada
            }
            Route::view($uri, "modul1-prototypes::pages.$view")->middleware("role:$roles")->name($name);
        }
    });

    Route::middleware([...Modul2ServiceProvider::WEB, 'auth'])->name('m2.')->group(function () use ($m2) {
        foreach ($m2 as $name => [$uri, $view, $roles]) {
            if (Route::has("m2.$name")) {
                continue; // fitur asli Kelompok 5 sudah ada
            }
            Route::view($uri, "modul1-prototypes::pages.$view")->middleware("role:$roles")->name($name);
        }
    });

    app('router')->getRoutes()->refreshNameLookups();
});
