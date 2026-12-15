<?php

declare(strict_types=1);

use App\Contracts\Modul1\Files\FileAction;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul2\Features\Graduation\Livewire\StudentGraduationPage;
use App\Modules\Modul2\Features\Graduation\Services\GraduationFileAccess;
use App\Modules\Modul2\Features\Graduation\Services\GraduationOverview;
use App\Shared\Navigation\Menu;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;
use Tests\Features\Modul2\Support\KelulusanKelompok;
use Tests\TestCase;

// F11.3–F11.5: halaman Kelulusan & Surat mahasiswa pada PostgreSQL asli (skema dari schema/), Figma M11.
uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function (): void {
    Storage::fake(config('modul1.files.disk', 'local'));
    $this->withoutVite();
});

it('mengarahkan tamu ke login dan menolak selain mahasiswa anggota kelompok', function (): void {
    $this->get('/kelulusan-saya')->assertRedirect('/login');

    $k = KelulusanKelompok::buat();
    $this->actingAs(User::query()->findOrFail($k['lecturers']['supervisor_1']))->get('/kelulusan-saya')->assertForbidden();

    $this->actingAs(Seed::user(AccountType::Student, $k['programId']));
    Livewire::test(StudentGraduationPage::class)->assertForbidden();
});

it('menampilkan Menu terkunci sebelum BAAF menerbitkan surat, tanpa galat', function (): void {
    $k = KelulusanKelompok::buat();

    $this->actingAs($k['student'])->get('/kelulusan-saya')->assertOk()
        ->assertSee('Kelulusan & Surat')
        ->assertSee('Menu terkunci')
        ->assertSee('Tersedia setelah surat diterbitkan BAAF.')
        ->assertSee('Kembali ke Dashboard')
        ->assertDontSee('Surat Tanda Telah Menyelesaikan Sidang');

    expect(app(GraduationOverview::class)->hasLetter($k['student']->id))->toBeFalse();
});

it('menampilkan STMS terbit beserta nomor, kode verifikasi, dan SKL yang belum terbit', function (): void {
    $k = KelulusanKelompok::buat();
    KelulusanKelompok::stms($k);
    $this->actingAs($k['student']);

    Livewire::test(StudentGraduationPage::class)
        ->assertDontSee('Menu terkunci')
        ->assertSee('STMS diterbitkan BAAF dengan tanda tangan digital.')
        ->assertSee('Belum siap yudisium')
        ->assertSee('SKL terbit bila artefak diterima BAAF, nilai akhir dipublikasikan, dan nilai tiap fase minimal BC.')
        ->assertSee('Surat Tanda Telah Menyelesaikan Sidang')
        ->assertSee('Untuk hasil Sidang TA-II minimal Lulus Dengan Perbaikan.')
        ->assertSee('Terbit · tanda tangan digital')
        ->assertSee('Nomor')->assertSee('112/STMS/FITE/VII/2027')
        ->assertSee('Kode verifikasi')->assertSee('SITA-STMS-91654E')
        ->assertSee('Lihat PDF')
        ->assertSee('Surat Keterangan Lulus Tugas Akhir')
        ->assertSee('Diterbitkan Prodi · tanda tangan basah atau resmi · tanpa angka nilai.')
        ->assertSee('Belum terbit')
        // Temuan demo 42: kartu Arsip & repositori tidak ditampilkan (F11.6 dihapus PRD v2, F11.5 disembunyikan).
        ->assertDontSee('Arsip digital')->assertDontSee('Repositori judul');

    expect(app(GraduationOverview::class)->hasLetter($k['student']->id))->toBeTrue();
});

it('membuka PDF STMS lewat URL bertanda tangan Modul 1 dan membatasi aksesnya', function (): void {
    $k = KelulusanKelompok::buat();
    KelulusanKelompok::stms($k);
    $fileId = (int) DB::table('graduation_letters')->where('student_id', $k['student']->id)->value('file_id');
    $this->actingAs($k['student']);

    $resolver = app(GraduationFileAccess::class);
    expect($resolver->resolve($fileId, $k['student']->id, FileAction::Download))->toBeTrue()
        ->and($resolver->resolve($fileId, Seed::user(AccountType::Baaf)->id, FileAction::Download))->toBeTrue()
        ->and($resolver->resolve($fileId, KelulusanKelompok::buat()['student']->id, FileAction::Download))->toBeFalse()
        ->and($resolver->resolve(999_999_999, $k['student']->id, FileAction::Download))->toBeNull();

    Livewire::test(StudentGraduationPage::class)->call('lihatPdf', 'skl')->assertNotFound();
    $page = Livewire::test(StudentGraduationPage::class)->call('lihatPdf', 'stms');
    expect($page->effects['redirect'] ?? $page->get('pesan'))->not->toBeNull();
});

it('menampilkan SKL terbit, siap yudisium, tanpa kartu arsip dan repositori', function (): void {
    $k = KelulusanKelompok::buat();
    KelulusanKelompok::stms($k);
    KelulusanKelompok::skl($k);
    DB::table('repository_entries')->insert([
        'ta_group_id' => $k['groupId'], 'title' => 'Sistem Monitoring', 'abstract' => 'Abstrak', 'year' => 2027, 'is_published' => true,
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $this->actingAs($k['student']);

    Livewire::test(StudentGraduationPage::class)
        ->assertSee('Siap yudisium')
        ->assertDontSee('Belum siap yudisium')
        ->assertSee('Terbit · tanda tangan Prodi')
        ->assertSee('087/SKL/S1IF/VIII/2027')
        ->assertSee('SITA-SKL-') // kode verifikasi SKL, sesuai desain (temuan demo 40)
        ->assertDontSee('Belum terbit')
        ->assertDontSee('Diarsipkan ·')
        ->assertDontSee('Terpublikasi di repositori');
});

it('tetap belum siap yudisium bila SKL belum ditandai siap', function (): void {
    $k = KelulusanKelompok::buat();
    KelulusanKelompok::skl($k, siapYudisium: false);
    $this->actingAs($k['student']);

    Livewire::test(StudentGraduationPage::class)
        ->assertSee('Belum siap yudisium')
        ->assertSee('087/SKL/S1IF/VIII/2027');
});

it('tidak menampilkan surat mahasiswa lain', function (): void {
    $a = KelulusanKelompok::buat();
    KelulusanKelompok::stms($a);
    $teman = KelulusanKelompok::anggotaBaru($a);

    $this->actingAs($teman);
    Livewire::test(StudentGraduationPage::class)->assertSee('Menu terkunci')->assertDontSee('112/STMS/FITE/VII/2027');
});

it('menyediakan mode simulasi Kelulusan & Surat', function (string $simulasi, array $terlihat, array $tidak): void {
    $k = KelulusanKelompok::buat();
    $this->actingAs($k['student']);

    $page = Livewire::withQueryParams(['simulasi' => $simulasi])->test(StudentGraduationPage::class);
    foreach ($terlihat as $teks) {
        $page->assertSee($teks);
    }
    foreach ($tidak as $teks) {
        $page->assertDontSee($teks);
    }
})->with([
    'terkunci' => ['terkunci', ['Menu terkunci', 'Tersedia setelah surat diterbitkan BAAF.', 'Kembali ke Dashboard'], ['Surat Tanda Telah Menyelesaikan Sidang']],
    'stms-terbit' => ['stms-terbit', ['Belum siap yudisium', '112/STMS/FITE/VII/2027', 'SITA-STMS-91654E', 'Belum terbit'], ['Menu terkunci', 'Belum diarsipkan']],
    'lulus-lengkap' => ['lulus-lengkap', ['Siap yudisium', '112/STMS/FITE/VII/2027', '087/SKL/S1IF/VIII/2027'], ['Belum terbit', 'Belum siap yudisium', 'Terpublikasi di repositori']],
]);

it('menjawab Lihat PDF pada mode simulasi tanpa membuka berkas', function (): void {
    $k = KelulusanKelompok::buat();
    $this->actingAs($k['student']);

    Livewire::withQueryParams(['simulasi' => 'stms-terbit'])->test(StudentGraduationPage::class)
        ->call('lihatPdf', 'stms')
        ->assertNoRedirect()
        ->assertSee('Mode simulasi: PDF contoh tidak tersedia.');
});

/** Anak menu "Nilai & Kelulusan" mahasiswa yang sedang login, menurut labelnya. */
function menuKelulusan(string $label): array
{
    $grup = Menu::for('mahasiswa')->firstWhere('label', 'Nilai & Kelulusan');

    return collect($grup['children'])->firstWhere('label', $label);
}

it('menggembok menu Kelulusan & Surat dan memberi lencana Artefak Akhir sebelum surat terbit', function (): void {
    $k = KelulusanKelompok::buat();
    $this->actingAs($k['student']);

    expect(menuKelulusan('Kelulusan & Surat'))->toMatchArray(['ready' => false])
        ->and(menuKelulusan('Artefak Akhir'))->toMatchArray(['ready' => true, 'count' => 1]);

    // Halamannya tetap terbuka lewat URL dan menampilkan keadaan terkunci (bukan 403).
    $this->get('/kelulusan-saya')->assertOk()->assertSee('Menu terkunci');
});

it('membuka menu Kelulusan & Surat setelah STMS terbit', function (): void {
    $k = KelulusanKelompok::buat();
    KelulusanKelompok::stms($k);
    $this->actingAs($k['student']);

    expect(menuKelulusan('Kelulusan & Surat'))->toMatchArray(['ready' => true]);
});
