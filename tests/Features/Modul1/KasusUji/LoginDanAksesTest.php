<?php

declare(strict_types=1);

// Kasus uji black box: Login dan hak akses (FR-M00-01, FR-M00-02, FR-M00-10).
// Setiap tes = satu baris di tabel kasus uji. Hanya melihat masukan (URL, isian form) dan
// keluaran (halaman tujuan, pesan, status HTTP), tanpa memanggil Service secara langsung.
// Jalankan: php artisan test tests/Features/Modul1/KasusUji

use App\Models\AccountType;
use Tests\Features\Modul1\Support\Seed;

// Seed::user() memberi semua akun uji kata sandi Rahasia123.

beforeEach(function () {
    Seed::bindRealReaders();
    $this->prodi = Seed::program('IF');
    $this->mahasiswa = Seed::user(AccountType::Student, $this->prodi, '11S26300');
    $this->koordinator = Seed::user(AccountType::Coordinator, $this->prodi, 'koordinator.uji');
});

it('TC-01 login dengan username dan kata sandi benar masuk ke Beranda', function () {
    $this->post('/login', ['username' => '11S26300', 'password' => 'Rahasia123'])
        ->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($this->mahasiswa);
});

it('TC-02 login dengan NIM huruf kecil ditolak', function () {
    $this->from('/login')->post('/login', ['username' => '11s26300', 'password' => 'Rahasia123'])
        ->assertRedirect('/login')
        ->assertSessionHasErrors('username');

    $this->assertGuest();
});

it('TC-03 kata sandi salah ditolak dan tetap belum masuk', function () {
    $this->from('/login')->post('/login', ['username' => '11S26300', 'password' => 'salah123'])
        ->assertRedirect('/login')
        ->assertSessionHasErrors('username');

    $this->assertGuest();
});

it('TC-04 percobaan login ke-6 dalam satu menit diblokir sementara', function () {
    for ($i = 0; $i < 5; $i++) {
        $this->from('/login')->post('/login', ['username' => '11S26300', 'password' => 'salah123']);
    }

    $this->from('/login')->post('/login', ['username' => '11S26300', 'password' => 'Rahasia123'])
        ->assertRedirect('/login')
        ->assertHeader('Retry-After');

    $this->assertGuest();
});

it('TC-05 akun dengan kata sandi awal wajib ganti kata sandi sebelum membuka Beranda', function () {
    $this->mahasiswa->forceFill(['must_change_password' => true])->save();

    $this->actingAs($this->mahasiswa)->get('/dashboard')
        ->assertRedirect('/profil/kata-sandi');
});

it('TC-06 mahasiswa tidak bisa membuka halaman verifikasi kelayakan milik Koordinator', function () {
    $this->actingAs($this->mahasiswa)->get('/verifikasi-kelayakan')
        ->assertForbidden();
});

it('TC-07 Koordinator bisa membuka halaman verifikasi kelayakan', function () {
    $this->actingAs($this->koordinator)->get('/verifikasi-kelayakan')
        ->assertOk();
});

it('TC-08 pengunjung yang belum login diarahkan ke halaman login', function () {
    $this->get('/dashboard')->assertRedirect('/login');
});
