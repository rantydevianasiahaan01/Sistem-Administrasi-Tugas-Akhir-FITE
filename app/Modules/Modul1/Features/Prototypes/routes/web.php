<?php

declare(strict_types=1);

/*
| Halaman PROTOTIPE Modul 1 (tampilan dari Figma "figma-proyek", data contoh, tanpa backend).
|
| - Hanya didaftarkan bila config('modul1.prototype_pages') = true (env MODUL1_PROTOTYPE_PAGES).
| - Didaftarkan setelah aplikasi selesai boot dan HANYA bila nama route-nya belum dipakai fitur asli.
|   Jadi begitu fitur asli (mis. Announcements) mendaftarkan `m1.pengumuman.index`, halaman
|   prototipe di sini otomatis tidak dipakai lagi. Hapus barisnya bila sudah tidak perlu.
| - Nama route sama dengan menu sidebar (config/modul1.php > menu).
*/

use App\Modules\Modul1\Modul1ServiceProvider;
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
        'pendaftaran.index' => ['pendaftaran', 'mahasiswa-pendaftaran', 'mahasiswa'],
        // Dosen
        'anak-bimbingan.index' => ['kelompok-bimbingan', 'dosen-kelompok-bimbingan', 'dosen'],
        'anak-penguji.index' => ['anak-penguji', 'dosen-anak-penguji', 'dosen'],
        'topik.index' => ['topik-saya', 'dosen-topik', 'dosen'],
        // Koordinator TA
        'verifikasi.index' => ['verifikasi-pendaftaran', 'koordinator-pendaftaran', 'koordinator'],
        'topik-dosen.index' => ['topik-dosen', 'koordinator-topik-dosen', 'koordinator'],
        'penguji.index' => ['penguji', 'koordinator-penguji', 'koordinator'],
        'perubahan.index' => ['pengajuan-perubahan', 'koordinator-perubahan', 'koordinator'],
        'monitoring.index' => ['pemantauan-bimbingan', 'koordinator-pemantauan', 'koordinator'],
        'validasi-mom.index' => ['validasi-mom', 'koordinator-validasi-mom', 'koordinator'],
        'validasi-dokumen.index' => ['validasi-dokumen', 'koordinator-validasi-dokumen', 'koordinator'],
        'konfigurasi.index' => ['konfigurasi', 'koordinator-konfigurasi', 'koordinator'],
        'template-form.index' => ['template-form', 'koordinator-template-form', 'koordinator'],
        // BAAF
        'akun.index' => ['kelola-akun', 'baaf-kelola-akun', 'baaf'],
        'baaf-verifikasi.index' => ['pendaftaran-ta', 'baaf-pendaftaran', 'baaf'],
        'dokumen-resmi.index' => ['sk-pembimbing', 'baaf-sk-pembimbing', 'baaf'],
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

    app('router')->getRoutes()->refreshNameLookups();
});
