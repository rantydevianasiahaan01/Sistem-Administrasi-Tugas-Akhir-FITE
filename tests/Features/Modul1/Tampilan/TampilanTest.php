<?php

declare(strict_types=1);

// Identitas visual & tema: logo IT Del, favicon, mode gelap, halaman error bermerek.

use App\Models\AccountType;
use Tests\Features\Modul1\Support\Seed;

it('file logo, favicon, dan ikon aplikasi tersedia', function (string $path) {
    expect(file_exists(public_path($path)))->toBeTrue()
        ->and(filesize(public_path($path)))->toBeGreaterThan(100);
})->with(['images/logo-del.png', 'favicon.ico', 'favicon-32.png', 'apple-touch-icon.png', 'images/icon-192.png', 'images/icon-512.png', 'site.webmanifest']);

it('halaman login memuat logo IT Del, favicon, dan skrip tema', function () {
    $this->get('/login')->assertOk()
        ->assertSee('images/logo-del.png', false)
        ->assertSee('rel="apple-touch-icon"', false)
        ->assertSee('rel="manifest"', false)
        ->assertSee('window.FiteTema', false)
        ->assertDontSee('Akun uji');
});

it('header punya tombol mode gelap dan pilihan Tampilan Terang/Gelap saja (tanpa Sistem, 9 Des 2026)', function () {
    $this->actingAs(Seed::user(AccountType::Coordinator, Seed::program('IF')))
        ->get('/dashboard')->assertOk()
        ->assertSee('Ganti mode tampilan')
        ->assertSee("FiteTema.set('light')", false)->assertSee("FiteTema.set('dark')", false)
        ->assertDontSee("FiteTema.set('system')", false)->assertDontSee('prefers-color-scheme', false);
});

it('halaman 404 dan 403 memakai tampilan bermerek', function () {
    $this->get('/halaman-yang-tidak-ada')->assertNotFound()
        ->assertSee('Halaman tidak ditemukan')->assertSee('images/logo-del.png', false);

    $this->actingAs(Seed::user(AccountType::Student, Seed::program('IF')))
        ->get('/nilai-akhir')->assertForbidden()->assertSee('Akses ditolak');
});

it('menu samping hanya menyorot satu anak: /kelulusan/surat tidak ikut menyorot Verifikasi Artefak (9 Des 2026)', function () {
    $html = $this->actingAs(Seed::user(AccountType::Baaf))->get('/kelulusan/surat')->assertOk()->getContent();

    preg_match_all('/<a[^>]*aria-current="page"[^>]*>\s*(?:<[^>]+>\s*)*([^<]+)/', $html, $m);
    $aktif = array_map('trim', $m[1]);
    expect($aktif)->toContain('Penerbitan Surat')->not->toContain('Verifikasi Artefak');
});

it('menu akun punya pilihan warna bilah atas (Biru, Merah, Hitam, Hijau, Ungu) seperti CIS (9 Des 2026)', function () {
    $this->actingAs(Seed::user(AccountType::Coordinator, Seed::program('IF')))
        ->get('/dashboard')->assertOk()
        ->assertSee('Warna bilah atas')
        ->assertSee("FiteWarnaKepala.set('merah')", false)->assertSee("FiteWarnaKepala.set('ungu')", false)
        ->assertSee('var(--fite-kepala, #0066CC)', false);
});
