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
use App\Shared\Http\Middleware\EnsureStudentGrouped;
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
    // Nilai view boleh berupa peta peran → view (Figma punya layar berbeda per peran untuk URL yang sama);
    // dipilih oleh pages/m2-per-peran ('*' = peran lain).
    $m2 = [
        // Koordinator (Figma K11–K17, K26–K42) · BAAF (Figma "PERUBAHAN · HTML v6" B04–B21).
        // BAAF tidak memverifikasi berkas pengajuan dan tidak melihat nilai.
        // Mahasiswa & Dosen: HTML v6 (#/m2/mhs-*, #/m2/dsn-*).
        'overview' => ['ringkasan-asesmen', ['mahasiswa' => 'm2-mhs-dash', 'dosen' => 'm2-dsn-dash', 'koordinator' => 'm2-koor-ringkasan', 'baaf' => 'm2-baaf-ringkasan'], $semua],
        'submissions.queue' => ['pengajuan-sidang', ['koordinator' => 'm2-koor-approval', 'dosen' => 'm2-dsn-persetujuan'], 'dosen|koordinator'],
        'submissions.index' => ['pengajuan-seminar-sidang', 'm2-mhs-ajuan', 'mahasiswa'], // dipakai hanya bila halaman asli F06.1 belum ada
        'supervision.index' => ['asesmen/anak-bimbingan', 'm2-dsn-bimbingan', 'dosen'], // usulan
        'revisions.mine' => ['revisi-saya', 'm2-mhs-revisi', 'mahasiswa'], // usulan
        'artifacts.mine' => ['artefak-akhir', 'm2-mhs-artefak', 'mahasiswa'], // usulan
        'graduation.mine' => ['kelulusan-saya', 'm2-mhs-lulus', 'mahasiswa'], // usulan
        'examiners.index' => ['penetapan-penguji', 'koordinator-penguji', 'koordinator'],
        'schedules.index' => ['jadwal-sidang', ['mahasiswa' => 'm2-mhs-jadwal', 'dosen' => 'm2-dsn-jadwal', 'koordinator' => 'm2-koor-penjadwalan', 'baaf' => 'm2-baaf-ruang-zoom'], $semua],
        'sessions.scores' => ['jadwal-sidang/{assessmentSchedule}/nilai', 'm2-lembar-nilai', 'dosen|koordinator'],
        'revisions.overdue' => ['pemantauan/revisi', 'm2-revisi', 'koordinator'],
        'final-grades.index' => ['nilai-akhir', 'm2-nilai-akhir', 'koordinator'],
        'final-grades.show' => ['nilai-akhir/{kelompok}', 'm2-koor-nilai-pratinjau', 'koordinator'], // usulan
        'score-locks.index' => ['kunci-nilai', 'm2-koor-kunci-nilai', 'koordinator'], // usulan
        'final-grades.mine' => ['nilai-saya', 'm2-nilai-saya', 'mahasiswa'],
        'graduation.index' => ['kelulusan', ['baaf' => 'm2-baaf-artefak', '*' => 'm2-kelulusan'], 'koordinator|baaf'],
        'graduation.letters' => ['kelulusan/surat', 'm2-baaf-surat', 'baaf'], // usulan
        'graduation.archive' => ['kelulusan/arsip', 'm2-baaf-arsip', 'baaf'], // usulan
        'repository' => ['repositori', 'm2-repositori', $semua],
        'reports' => ['laporan', 'm2-laporan', 'koordinator|baaf'],
        'exports.index' => ['ekspor', ['koordinator' => 'm2-koor-ekspor', 'baaf' => 'm2-ekspor'], 'koordinator|baaf'], // usulan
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

    // Halaman Modul 2 yang di menu mahasiswa berlabel requires=kelompok (config/modul1.php).
    $kunciMahasiswa = collect(config('modul1.menu.mahasiswa', []))
        ->flatMap(fn ($i) => $i['children'] ?? [$i])
        ->filter(fn ($i) => ($i['requires'] ?? null) === 'kelompok' && str_starts_with((string) ($i['route'] ?? ''), 'm2.'))
        ->map(fn ($i) => substr($i['route'], 3))->values()->all();

    Route::middleware([...Modul2ServiceProvider::WEB, 'auth'])->name('m2.')->group(function () use ($m2, $kunciMahasiswa) {
        foreach ($m2 as $name => [$uri, $view, $roles]) {
            if (Route::has("m2.$name")) {
                continue; // fitur asli Kelompok 5 sudah ada (gembok dipasang di bawah)
            }
            $route = is_array($view)
                ? Route::view($uri, 'modul1-prototypes::pages.m2-per-peran', ['peta' => $view])->middleware("role:$roles")->name($name)
                : Route::view($uri, "modul1-prototypes::pages.$view")->middleware("role:$roles")->name($name);
            // Mahasiswa baru bisa membuka halaman ini setelah Layak + dipetakan ke kelompok (menu requires=kelompok).
            if (in_array($name, $kunciMahasiswa, true)) {
                $route->middleware(EnsureStudentGrouped::class);
            }
        }
    });

    // Halaman ASLI Kelompok 5 di menu mahasiswa yang berlabel requires=kelompok (mis. /revisi, PR #71)
    // ikut digembok tanpa mengubah file Modul 2: middleware ditambahkan pada objek rutenya.
    // Nama rute yang didaftarkan lewat ->name() baru terbaca setelah lookup disegarkan.
    app('router')->getRoutes()->refreshNameLookups();
    foreach ($kunciMahasiswa as $name) {
        $asli = app('router')->getRoutes()->getByName("m2.$name");
        if ($asli !== null && ! in_array(EnsureStudentGrouped::class, $asli->middleware(), true)) {
            $asli->middleware(EnsureStudentGrouped::class);
        }
    }

    app('router')->getRoutes()->refreshNameLookups();
});
