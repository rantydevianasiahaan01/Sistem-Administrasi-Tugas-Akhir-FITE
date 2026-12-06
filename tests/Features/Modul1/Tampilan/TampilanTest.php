<?php

declare(strict_types=1);

// Identitas visual & tema: logo IT Del, favicon, mode gelap, halaman error bermerek.

use App\Models\AccountType;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Features\Modul1\Support\Seed;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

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

it('header punya tombol mode gelap dan pilihan Tampilan', function () {
    $this->actingAs(Seed::user(AccountType::Coordinator, Seed::program('IF')))
        ->get('/dashboard')->assertOk()
        ->assertSee('Ganti mode tampilan')
        ->assertSee('Terang')->assertSee('Gelap')->assertSee('Sistem');
});

it('halaman 404 dan 403 memakai tampilan bermerek', function () {
    $this->get('/halaman-yang-tidak-ada')->assertNotFound()
        ->assertSee('Halaman tidak ditemukan')->assertSee('images/logo-del.png', false);

    $this->actingAs(Seed::user(AccountType::Student, Seed::program('IF')))
        ->get('/nilai-akhir')->assertForbidden()->assertSee('Akses ditolak');
});
