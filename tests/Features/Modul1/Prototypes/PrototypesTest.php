<?php

declare(strict_types=1);

// Halaman prototipe (Features/Prototypes): tampilan Figma dengan data contoh untuk menu yang
// fiturnya belum dibuat. Dicek: tampil untuk peran yang benar, ditolak untuk peran lain,
// dan menu sidebar tidak lagi terkunci.

use App\Models\AccountType;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Features\Modul1\Support\Seed;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function () {
    $if = Seed::program('IF');
    $this->users = [
        'mahasiswa' => Seed::user(AccountType::Student, $if),
        'dosen' => Seed::user(AccountType::Lecturer, $if),
        'koordinator' => Seed::user(AccountType::Coordinator, $if),
        'baaf' => Seed::user(AccountType::Baaf),
    ];
});

it('setiap halaman prototipe tampil untuk perannya dan ditandai "Prototipe"', function (string $role, string $uri, string $judul) {
    $this->actingAs($this->users[$role])->get($uri)
        ->assertOk()->assertSee($judul)->assertSee('Prototipe');
})->with([
    ['mahasiswa', '/pendaftaran', 'Status & Riwayat Kelayakan'],
    ['mahasiswa', '/pengumuman', 'Pengumuman'],
    ['mahasiswa', '/timeline', 'Timeline Periode'],
    ['dosen', '/kelompok-bimbingan', 'Kelompok Bimbingan'],
    ['dosen', '/anak-penguji', 'Anak Penguji'],
    ['dosen', '/topik-saya', 'Topik TA Saya'],
    ['koordinator', '/verifikasi-pendaftaran', 'Antrean Verifikasi Pendaftaran'],
    ['koordinator', '/topik-dosen', 'Verifikasi Topik Dosen'],
    ['koordinator', '/penguji', 'Penetapan Penguji'],
    ['koordinator', '/pengajuan-perubahan', 'Pengajuan Perubahan'],
    ['koordinator', '/pemantauan-bimbingan', 'Pemantauan Kelompok'],
    ['koordinator', '/validasi-mom', 'Bimbingan'],
    ['koordinator', '/validasi-dokumen', 'Validasi Dokumen'],
    ['koordinator', '/konfigurasi', 'Konfigurasi Prodi'],
    ['koordinator', '/template-form', 'Template Form Resmi'],
    ['koordinator', '/pengumuman', 'Kelola Pengumuman'],
    ['baaf', '/kelola-akun', 'Kelola Akun'],
    ['baaf', '/pendaftaran-ta', 'Pendaftaran & Bukti Syarat'],
    ['baaf', '/sk-pembimbing', 'Data SK Pembimbing'],
]);

it('peran lain ditolak (403) dan tamu diarahkan ke login', function () {
    $this->actingAs($this->users['mahasiswa'])->get('/kelola-akun')->assertForbidden();
    $this->actingAs($this->users['baaf'])->get('/pendaftaran')->assertForbidden();
    $this->actingAs($this->users['dosen'])->get('/konfigurasi')->assertForbidden();
    auth()->logout();
    $this->get('/pengumuman')->assertRedirect('/login');
});

it('menu Modul 1 di sidebar tidak terkunci lagi; menu Modul 2 tetap terkunci', function () {
    $this->actingAs($this->users['koordinator'])->get('/dashboard')->assertOk()
        ->assertSee('href="'.route('m1.konfigurasi.index').'"', false)
        ->assertSee('Laporan (belum tersedia)', false);
});
