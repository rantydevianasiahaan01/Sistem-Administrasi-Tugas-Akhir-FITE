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
    ['mahasiswa', '/timeline', 'Timeline Periode'],
    ['dosen', '/topik-saya', 'Topik TA Saya'],
    ['koordinator', '/topik-dosen', 'Verifikasi Topik Dosen'],
    ['koordinator', '/pengajuan-perubahan', 'Pengajuan Perubahan'],
    ['koordinator', '/pemantauan-bimbingan', 'Pemantauan Kelompok'],
    ['koordinator', '/validasi-mom', 'Bimbingan'],
    ['koordinator', '/validasi-dokumen', 'Validasi Dokumen'],
    ['baaf', '/sk-pembimbing', 'Data SK Pembimbing'],
    // Modul 2 (nama route m2.*, sesuai rancangan route)
    ['mahasiswa', '/jadwal-sidang', 'Seminar & Sidang'],
    ['dosen', '/jadwal-sidang', 'Jadwal Seminar & Sidang'],
    ['dosen', '/pengajuan-sidang', 'Surat Siap Maju'],
    ['dosen', '/jadwal-sidang/1/nilai', 'Lembar Nilai'],
    ['koordinator', '/penetapan-penguji', 'Penetapan Penguji'],
    ['koordinator', '/pemantauan/revisi', 'Pemantauan Revisi'],
    ['koordinator', '/nilai-akhir', 'Nilai Akhir TA'],
    ['koordinator', '/laporan', 'Laporan Tugas Akhir'],
    ['mahasiswa', '/nilai-saya', 'Nilai & Kelulusan'],
    ['mahasiswa', '/repositori', 'Repositori TA'],
    ['baaf', '/pengajuan-sidang', 'Periksa berkas'],
    ['baaf', '/kelulusan', 'Kelulusan TA'],
    ['baaf', '/ekspor', 'Ekspor Data'],
]);

it('peran lain ditolak (403) dan tamu diarahkan ke login', function () {
    $this->actingAs($this->users['mahasiswa'])->get('/sk-pembimbing')->assertForbidden();
    $this->actingAs($this->users['mahasiswa'])->get('/nilai-akhir')->assertForbidden();
    $this->actingAs($this->users['dosen'])->get('/ekspor')->assertForbidden();
    $this->actingAs($this->users['dosen'])->get('/konfigurasi')->assertForbidden();
    auth()->logout();
    $this->get('/pengumuman')->assertRedirect('/login');
});

it('tidak ada lagi menu terkunci di sidebar keempat peran', function (string $role) {
    $html = $this->actingAs($this->users[$role])->get('/dashboard')->assertOk()->getContent();
    expect($html)->not->toContain('(belum tersedia)')->not->toContain('aria-disabled="true" tabindex="-1"');
})->with(['mahasiswa', 'dosen', 'koordinator', 'baaf']);
