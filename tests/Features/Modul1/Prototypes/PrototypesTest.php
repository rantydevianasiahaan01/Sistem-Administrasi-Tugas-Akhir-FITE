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
    ['mahasiswa', '/jadwal-sidang', 'Jadwal Seminar/Sidang'],
    ['mahasiswa', '/ringkasan-asesmen', 'Dashboard Mahasiswa'],
    ['mahasiswa', '/pengajuan-seminar', 'Pemeriksaan Otomatis Syarat Maju'],
    ['mahasiswa', '/revisi-saya', 'Belum ada revisi'],
    ['mahasiswa', '/artefak-akhir', 'Checklist artefak akhir · S1IF'],
    ['mahasiswa', '/kelulusan-saya', 'Surat Keterangan Lulus Tugas Akhir'],
    ['dosen', '/ringkasan-asesmen', 'Dashboard Dosen'],
    ['dosen', '/asesmen/anak-bimbingan', 'Kelompok bimbingan'],
    ['dosen', '/pengajuan-sidang?jenis=revisi', 'Menunggu persetujuan · Seminar Proposal'],
    ['dosen', '/jadwal-sidang', 'Jadwal saya'],
    ['dosen', '/pengajuan-sidang', 'Riwayat · Seminar Proposal'],
    ['dosen', '/jadwal-sidang/1/nilai', 'Lembar Nilai'],
    ['koordinator', '/penetapan-penguji', 'Penetapan Penguji'],
    ['koordinator', '/pemantauan/revisi', 'Pemantauan Revisi'],
    // Koordinator Modul 2 (Figma K11–K17, K32)
    ['koordinator', '/ringkasan-asesmen', 'Dashboard Koordinator TA · S1IF'],
    ['koordinator', '/pengajuan-sidang', 'Approval Pengajuan'],
    ['koordinator', '/pengajuan-sidang?tahap=ta1', 'Menunggu approval · Sidang TA-I'],
    ['koordinator', '/jadwal-sidang', 'Penjadwalan Seminar/Sidang'],
    ['koordinator', '/nilai-akhir', 'Nilai Akhir · S1IF'],
    ['koordinator', '/nilai-akhir/TAIF-1', 'Nilai Akhir · TAIF-1'],
    ['koordinator', '/kunci-nilai', 'Belum ada nilai terkunci.'],
    ['koordinator', '/laporan', 'Monitoring & Statistik'],
    ['koordinator', '/ekspor', 'Ekspor Rekap & Nilai'],
    ['mahasiswa', '/nilai-saya', 'Nilai & Kelulusan'],
    ['mahasiswa', '/repositori', 'Repositori TA'],
    ['koordinator', '/kelulusan', 'Kelulusan TA'],
    // BAAF (Figma "PERUBAHAN · HTML v6" B04–B11, B16–B21)
    ['baaf', '/ringkasan-asesmen', 'Dashboard BAAF'],
    ['baaf', '/jadwal-sidang', 'Ruang & Tautan Zoom'],
    ['baaf', '/jadwal-sidang?tahap=ta1', 'Perlu ruang & tautan Zoom · Sidang TA-I'],
    ['baaf', '/kelulusan', 'Verifikasi Artefak Akhir'],
    ['baaf', '/kelulusan?tahap=ta1', 'pantau di tab Sidang TA-II'],
    ['baaf', '/kelulusan/surat', 'Penerbitan STMS dan Surat Keterangan Lulus TA'],
    ['baaf', '/kelulusan/arsip', 'TA-FITE / 2026/2027 / S1IF / TAIF-1'],
    ['baaf', '/ekspor', 'Ekspor Rekap'],
]);

it('peran lain ditolak (403) dan tamu diarahkan ke login', function () {
    $this->actingAs($this->users['mahasiswa'])->get('/sk-pembimbing')->assertForbidden();
    $this->actingAs($this->users['mahasiswa'])->get('/nilai-akhir')->assertForbidden();
    $this->actingAs($this->users['dosen'])->get('/ekspor')->assertForbidden();
    // BAAF tidak memverifikasi berkas pengajuan dan tidak melihat nilai (Figma revisi HTML v6).
    $this->actingAs($this->users['baaf'])->get('/pengajuan-sidang')->assertForbidden();
    $this->actingAs($this->users['baaf'])->get('/nilai-akhir')->assertForbidden();
    $this->actingAs($this->users['dosen'])->get('/konfigurasi')->assertForbidden();
    auth()->logout();
    $this->get('/pengumuman')->assertRedirect('/login');
});

it('tidak ada menu terkunci untuk dosen, koordinator, dan BAAF', function (string $role) {
    $html = $this->actingAs($this->users[$role])->get('/dashboard')->assertOk()->getContent();
    expect($html)->not->toContain('(belum tersedia)')->not->toContain('aria-disabled="true" tabindex="-1"');
})->with(['dosen', 'koordinator', 'baaf']);

it('mahasiswa belum berkelompok: Kelompok TA, Seminar & Sidang, Nilai & Kelulusan terkunci dengan catatan (Figma M-01)', function () {
    $html = $this->actingAs($this->users['mahasiswa'])->get('/dashboard')->assertOk()->getContent();
    expect($html)->toContain('Tersedia setelah status Layak dan dipetakan ke kelompok')
        ->toContain('Kelompok TA (belum tersedia)')->toContain('Nilai &amp; Kelulusan (belum tersedia)')
        ->not->toContain('Pendaftaran TA (belum tersedia)');
});

it('menu BAAF mengikuti revisi Figma: Akun Pengguna, tanpa Master Data, submenu Kelulusan', function () {
    $html = $this->actingAs($this->users['baaf'])->get('/dashboard')->assertOk()->getContent();
    expect($html)->toContain('Akun Pengguna')->toContain('Ringkasan Asesmen')->toContain('Arsip Digital')
        ->toContain('Ekspor Rekap &amp; Jadwal')->not->toContain('Master Data')->not->toContain('Kelola Akun');
});

it('menu Koordinator mengikuti Figma K01–K42 dan header menampilkan prodi · periode', function () {
    $html = $this->actingAs($this->users['koordinator'])->get('/dashboard')->assertOk()->getContent();
    expect($html)->toContain('Approval Pengajuan')->toContain('Penjadwalan')->toContain('Kunci Nilai')
        ->toContain('Monitoring &amp; Statistik')->toContain('Ekspor Rekap')->toContain('IF · ')
        ->not->toContain('Pemantauan Revisi')->not->toContain('Syarat Kelayakan');
});

it('pratinjau nilai kelompok yang tidak ada menghasilkan 404', function () {
    $this->actingAs($this->users['koordinator'])->get('/nilai-akhir/TAIF-99')->assertNotFound();
});
