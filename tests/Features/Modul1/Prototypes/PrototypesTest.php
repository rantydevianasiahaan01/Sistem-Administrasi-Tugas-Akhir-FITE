<?php

declare(strict_types=1);

// Halaman prototipe (Features/Prototypes): tampilan Figma dengan data contoh untuk menu yang
// fiturnya belum dibuat. Dicek: tampil untuk peran yang benar, ditolak untuk peran lain,
// dan menu sidebar tidak lagi terkunci.

use App\Models\AccountType;
use Illuminate\Support\Facades\DB;
use Tests\Features\Modul1\Support\Seed;

beforeEach(function () {
    $if = Seed::program('IF');
    $this->users = [
        'mahasiswa' => Seed::user(AccountType::Student, $if),
        'dosen' => Seed::user(AccountType::Lecturer, $if),
        'koordinator' => Seed::user(AccountType::Coordinator, $if),
        'baaf' => Seed::user(AccountType::Baaf),
    ];

    // Mahasiswa yang sudah Layak dan dipetakan ke kelompok: halaman Seminar & Sidang / Nilai & Kelulusan terbuka.
    $period = Seed::period($if);
    $mhs = Seed::user(AccountType::Student, $if);
    $reg = Seed::registration($mhs->id, $period, [], 'eligible');
    $group = Seed::group($if, $period, $this->users['koordinator']->id, ['version' => 1, 'parameters' => ['max_group_members' => 3]]);
    DB::table('group_members')->insert(['ta_group_id' => $group, 'student_id' => $mhs->id, 'ta_registration_id' => $reg, 'is_active' => true, 'joined_at' => now()]);
    $this->users['mhs_kelompok'] = $mhs;
});

it('setiap halaman prototipe tampil untuk perannya tanpa label "Prototipe tampilan" (tampilan polos)', function (string $role, string $uri, string $judul) {
    $this->actingAs($this->users[$role])->get($uri)
        ->assertOk()->assertSee($judul)->assertDontSee('Prototipe tampilan');
})->with([
    ['koordinator', '/validasi-dokumen', 'Validasi Dokumen'],
    // Modul 2 (nama route m2.*, sesuai rancangan route)
    ['mhs_kelompok', '/jadwal-sidang', 'Jadwal Seminar/Sidang'],
    ['mhs_kelompok', '/ringkasan-asesmen', 'Dashboard Mahasiswa'],
    ['mhs_kelompok', '/revisi-saya', 'Belum ada revisi'],
    // /artefak-akhir dan /kelulusan-saya kini halaman asli Kelompok 5 (F11.1, F11.3–F11.5, Figma M11).
    // Rinciannya diuji di tests/Features/Modul2/Graduation/.
    ['mhs_kelompok', '/artefak-akhir', 'Checklist artefak akhir ·'],
    ['dosen', '/ringkasan-asesmen', 'Dashboard Dosen'],
    // /asesmen/anak-bimbingan kini halaman asli Kelompok 5 (temuan demo 17); diuji di tests/Features/Modul2/Assessment/SupervisedGroupsPageTest.php.
    ['dosen', '/asesmen/anak-bimbingan', 'Daftar kelompok bimbingan'],
    // /pengajuan-sidang kini halaman asli Kelompok 5 (F06.4, Approval Pengajuan Koordinator TA); Dosen dialihkan ke
    // /persetujuan-pembimbing. Diuji di tests/Features/Modul2/Submissions/CoordinatorApprovalPageTest.php.
    ['dosen', '/jadwal-sidang', 'Jadwal saya'],
    ['dosen', '/jadwal-sidang/1/nilai', 'Lembar Nilai'],
    ['koordinator', '/penetapan-penguji', 'Penetapan Penguji'],
    ['koordinator', '/pemantauan/revisi', 'Pemantauan Revisi'],
    // Koordinator Modul 2 (Figma K11–K17, K32)
    ['koordinator', '/ringkasan-asesmen', 'Dashboard Koordinator TA · IF'], // halaman asli F12.3; kode prodi tes 'IF'
    ['koordinator', '/pengajuan-sidang', 'Approval Pengajuan'],
    ['koordinator', '/pengajuan-sidang?tahap=ta1', 'Menunggu approval · Sidang TA-I'],
    ['koordinator', '/jadwal-sidang', 'Penjadwalan Seminar/Sidang'],
    // /nilai-akhir dan /nilai-akhir/{kelompok} kini halaman asli Kelompok 5 (F10.1); judul memakai kode prodi dari data (di sini "IF").
    // Rinciannya diuji di tests/Features/Modul2/FinalGrades/FinalGradePagesTest.php.
    ['koordinator', '/nilai-akhir', 'Nilai Akhir · IF'],
    ['koordinator', '/nilai-akhir/TAIF-1', 'Nilai Akhir · TAIF-1'],
    // /kunci-nilai kini halaman asli Kelompok 5 (PR #84, F08.9), diuji di tests/Features/Modul2/Assessment/ScoreLockPageTest.php.
    ['koordinator', '/laporan', 'Monitoring & Statistik'],
    ['koordinator', '/ekspor', 'Ekspor Rekap & Nilai'],
    ['mhs_kelompok', '/nilai-saya', 'Nilai & Kelulusan'],
    ['mahasiswa', '/repositori', 'Repositori TA'],
    // BAAF (Figma "PERUBAHAN · HTML v6" B04–B11, B16–B21)
    ['baaf', '/ringkasan-asesmen', 'Dashboard BAAF'],
    ['baaf', '/jadwal-sidang', 'Ruang & Tautan Zoom'],
    ['baaf', '/jadwal-sidang?tahap=ta1', 'Perlu ruang & tautan Zoom · Sidang TA-I'],
    // /kelulusan dan /kelulusan/surat kini halaman asli Kelompok 5 (Kelulusan BAAF: Verifikasi Artefak, Penerbitan Surat),
    // khusus BAAF (menu Koordinator tidak memuat Kelulusan). Rinciannya diuji di tests/Features/Modul2/Graduation/.
    ['baaf', '/kelulusan', 'Verifikasi Artefak Akhir'],
    ['baaf', '/kelulusan?tab=seminar-proposal', 'Menunggu verifikasi artefak · Seminar Proposal'],
    ['baaf', '/kelulusan/surat', 'Menunggu penerbitan surat'],
    ['baaf', '/kelulusan/arsip', 'TA-FITE / 2026/2027 / S1IF / TAIF-1'],
    ['baaf', '/ekspor', 'Ekspor Rekap'],
]);

it('peran lain ditolak (403) dan tamu diarahkan ke login', function () {
    $this->actingAs($this->users['mahasiswa'])->get('/nilai-akhir')->assertForbidden();
    $this->actingAs($this->users['dosen'])->get('/ekspor')->assertForbidden();
    // BAAF tidak memverifikasi berkas pengajuan dan tidak melihat nilai (Figma revisi HTML v6).
    $this->actingAs($this->users['baaf'])->get('/pengajuan-sidang')->assertForbidden();
    $this->actingAs($this->users['baaf'])->get('/nilai-akhir')->assertForbidden();
    // Kelulusan (Verifikasi Artefak, Penerbitan Surat) hanya untuk BAAF.
    $this->actingAs($this->users['koordinator'])->get('/kelulusan')->assertForbidden();
    $this->actingAs($this->users['koordinator'])->get('/kelulusan/surat')->assertForbidden();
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

it('mahasiswa belum berkelompok: halaman Seminar & Sidang dan Nilai & Kelulusan menampilkan "Menu terkunci" (HTML v6)', function (string $uri) {
    $this->actingAs($this->users['mahasiswa'])->get($uri)->assertForbidden()
        ->assertSee('Menu terkunci')->assertSee('Tersedia setelah status Layak dan dipetakan ke kelompok');
    $this->actingAs($this->users['mhs_kelompok'])->get($uri)->assertOk()->assertDontSee('Menu terkunci');
})->with(['/ringkasan-asesmen', '/jadwal-sidang', '/revisi', '/artefak-akhir']);

// /kelulusan-saya kini halaman asli Kelompok 5 (F11.3–F11.5, Figma M11): mahasiswa berkelompok tetap melihat "Menu terkunci"
// sampai BAAF menerbitkan surat. Rinciannya diuji di tests/Features/Modul2/Graduation/StudentGraduationPageTest.php.
it('halaman Kelulusan & Surat mahasiswa: terkunci tanpa kelompok, dan menunggu surat BAAF bila sudah berkelompok', function () {
    $this->actingAs($this->users['mahasiswa'])->get('/kelulusan-saya')->assertForbidden()
        ->assertSee('Menu terkunci')->assertSee('Tersedia setelah status Layak dan dipetakan ke kelompok');
    $this->actingAs($this->users['mhs_kelompok'])->get('/kelulusan-saya')->assertOk()
        ->assertSee('Menu terkunci')->assertSee('Tersedia setelah surat diterbitkan BAAF.');
});

// /nilai-saya kini halaman asli Kelompok 5 (F10.4, Figma M10 › 143:3077): mahasiswa berkelompok tetap melihat "Menu terkunci"
// sampai Koordinator mempublikasikan nilai. Rinciannya diuji di tests/Features/Modul2/FinalGrades/FinalGradePublicationTest.php.
it('halaman Nilai mahasiswa: terkunci tanpa kelompok, dan menunggu publikasi nilai bila sudah berkelompok', function () {
    $this->actingAs($this->users['mahasiswa'])->get('/nilai-saya')->assertForbidden()
        ->assertSee('Menu terkunci')->assertSee('Tersedia setelah status Layak dan dipetakan ke kelompok');
    $this->actingAs($this->users['mhs_kelompok'])->get('/nilai-saya')->assertOk()
        ->assertSee('Menu terkunci')->assertSee('Tersedia setelah nilai dipublikasikan Koordinator.');
});
