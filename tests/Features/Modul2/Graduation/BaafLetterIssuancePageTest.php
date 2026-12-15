<?php

declare(strict_types=1);

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Files\FileAccessService;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\Dashboard\Services\MenuBadgeCounter;
use App\Modules\Modul2\Features\Graduation\Data\LetterRow;
use App\Modules\Modul2\Features\Graduation\Livewire\BaafLetterIssuancePage;
use App\Modules\Modul2\Features\Graduation\Livewire\StudentGraduationPage;
use App\Modules\Modul2\Features\Graduation\Services\GraduationOverview;
use App\Modules\Modul2\Features\Graduation\Services\LetterIssuance;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;
use Tests\Features\Modul2\Support\KelulusanBaaf;
use Tests\TestCase;

// Kelulusan › Penerbitan Surat (BAAF) pada PostgreSQL asli: syarat, unggah/ganti/kirim STMS & SKL, siap yudisium, repositori.
uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function (): void {
    Storage::fake(config('modul1.files.disk', 'local'));
    $this->withoutVite();
});

function baris(array $k, string $type, User $student): LetterRow
{
    return app(LetterIssuance::class)->detail($k['baaf'], $k['groupId'])->row($type, $student->id);
}

/** Unggah lalu kirim satu surat lewat layanan. */
function terbitkan(array $k, string $type, User $student): bool
{
    $service = app(LetterIssuance::class);
    $service->upload($k['baaf'], $k['groupId'], $student->id, $type, KelulusanBaaf::pdf(strtoupper($type).'_'.$student->username.'.pdf'));

    return $service->send($k['baaf'], $k['groupId'], $student->id, $type);
}

it('hanya dapat dibuka akun BAAF', function (): void {
    $this->get('/kelulusan/surat')->assertRedirect('/login');

    $k = KelulusanBaaf::siapSurat();
    $this->actingAs($k['student'])->get('/kelulusan/surat')->assertForbidden();
    $this->actingAs(User::query()->findOrFail($k['lecturers']['supervisor_1']))->get('/kelulusan/surat')->assertForbidden();

    $this->actingAs($k['baaf'])->get('/kelulusan/surat')->assertOk()
        ->assertSee('Penerbitan Surat')
        ->assertSee('STMS dan SKL dibuat serta ditandatangani di luar sistem. BAAF mengunggah berkas per mahasiswa, lalu mengirimkannya ke mahasiswa.')
        ->assertSee('Menunggu penerbitan surat')
        ->assertSee('Riwayat penerbitan surat');

    expect(fn () => app(LetterIssuance::class)->queue($k['student']))->toThrow(NotAuthorizedException::class);
});

it('menampilkan antrean dan rincian kelompok dengan syarat terpenuhi', function (): void {
    $k = KelulusanBaaf::siapSurat();
    $this->actingAs($k['baaf']);

    Livewire::test(BaafLetterIssuancePage::class)
        ->assertSee('Kelompok yang sudah menyelesaikan Sidang TA-II.')
        ->assertSee('Kelompok yang seluruh STMS dan SKL-nya sudah terkirim ke mahasiswa.')
        ->assertSee(KelulusanBaaf::JUDUL)
        ->assertSee('STMS & SKL')
        ->assertSee('Belum diunggah')
        ->call('bukaDetail', $k['groupId'])
        ->assertSee('Kembali ke daftar')
        ->assertSee('Hasil Sidang TA-II')
        ->assertSee('Lulus Dengan Perbaikan')
        ->assertSee('Proses penerbitan')
        ->assertSee('Syarat penerbitan')
        ->assertSee('Hasil Sidang TA-II minimal Lulus Dengan Perbaikan dan revisi disetujui')
        ->assertSee('Artefak akhir diterima BAAF')
        ->assertSee('Nilai akhir sudah dipublikasikan dan tiap fase minimal BC')
        ->assertDontSee('Belum terpenuhi')
        ->assertSee('Surat Tanda Telah Menyelesaikan Sidang (STMS)')
        ->assertSee('Surat Keterangan Lulus TA (SKL)')
        ->assertSee('0/2 terkirim')
        ->assertSee('Unggah berkas')
        ->assertSee('Kirim STMS dan SKL ke setiap mahasiswa. Setelah semua surat terkirim, kelompok ditandai siap yudisium.');

    $detail = app(LetterIssuance::class)->detail($k['baaf'], $k['groupId']);
    expect($detail->resultOk)->toBeTrue()->and($detail->artifactsOk)->toBeTrue()->and($detail->gradesOk)->toBeTrue();
});

it('menahan SKL selama nilai akhir baru difinalisasi dan belum dipublikasikan (DEF-BB-007)', function (): void {
    $k = KelulusanBaaf::siapSurat();
    expect(app(LetterIssuance::class)->detail($k['baaf'], $k['groupId'])->allows('skl'))->toBeTrue();

    DB::table('final_grades')->where('ta_group_id', $k['groupId'])->update(['status' => 'finalized', 'published_at' => null]);
    $detail = app(LetterIssuance::class)->detail($k['baaf'], $k['groupId']);

    expect($detail->gradesOk)->toBeFalse()
        ->and($detail->allows('skl'))->toBeFalse()
        ->and($detail->allows('stms'))->toBeTrue()
        ->and(fn () => terbitkan($k, 'skl', $k['student']))->toThrow(RuleViolationException::class);
    expect(DB::table('graduation_letters')->where('student_id', $k['student']->id)->where('type', 'skl')->exists())->toBeFalse();
});

it('menjaga syarat penerbitan: STMS butuh revisi disetujui, SKL butuh seluruh syarat', function (): void {
    $k = KelulusanBaaf::siapSurat();
    $service = app(LetterIssuance::class);

    KelulusanBaaf::nilaiKurang($k['student2']);
    $service->forget();
    $detail = $service->detail($k['baaf'], $k['groupId']);
    expect($detail->gradesOk)->toBeFalse()->and($detail->allows('stms'))->toBeTrue()->and($detail->allows('skl'))->toBeFalse();

    expect(fn () => $service->upload($k['baaf'], $k['groupId'], $k['student']->id, 'skl', KelulusanBaaf::pdf()))
        ->toThrow(RuleViolationException::class);
    $service->upload($k['baaf'], $k['groupId'], $k['student']->id, 'stms', KelulusanBaaf::pdf());

    KelulusanBaaf::revisiBelumSelesai($k['groupId']);
    $service->forget();
    expect(fn () => $service->send($k['baaf'], $k['groupId'], $k['student']->id, 'stms'))->toThrow(RuleViolationException::class);

    $this->actingAs($k['baaf']);
    Livewire::test(BaafLetterIssuancePage::class)->call('bukaDetail', $k['groupId'])->assertSee('Belum terpenuhi');
});

it('memvalidasi berkas PDF maksimal 5 MB pada modal unggah', function (): void {
    $k = KelulusanBaaf::siapSurat();
    $this->actingAs($k['baaf']);

    $page = Livewire::test(BaafLetterIssuancePage::class)
        ->call('bukaDetail', $k['groupId'])
        ->call('bukaUnggah', 'stms', $k['student']->id)
        ->assertSee('Unggah STMS · '.$k['student']->name)
        ->assertSee('STMS sudah dibuat, diberi nomor, dan ditandatangani di luar sistem. Cukup unggah berkas finalnya di sini.')
        ->assertSee('Pilih berkas atau tarik ke sini')
        ->assertSee('Setelah diunggah, status menjadi Siap dikirim. Mahasiswa menerima surat setelah Anda menekan Kirim.');

    $page->set('berkasSurat', UploadedFile::fake()->create('STMS.docx', 20))->assertHasErrors('berkasSurat');
    $page->set('berkasSurat', KelulusanBaaf::pdf('Besar.pdf', 5200))->assertHasErrors(['berkasSurat' => 'max']);
    $page->call('unggah')->assertHasErrors('berkasSurat');

    expect(baris($k, 'stms', $k['student'])->state)->toBe(LetterRow::NONE);

    $page->set('berkasSurat', KelulusanBaaf::pdf('STMS_final.pdf'))
        ->assertHasNoErrors()
        ->assertSee('STMS_final.pdf')
        ->assertSee('siap diunggah')
        ->assertSee('Hapus')
        ->call('hapusBerkas')
        ->assertSet('berkasSurat', null);
});

it('tombol Unggah tidak lagi dinonaktifkan ulang oleh wire:loading.attr saat berkas diunggah (temuan demo 40)', function (): void {
    $k = KelulusanBaaf::siapSurat();
    $this->actingAs($k['baaf']);

    $html = Livewire::test(BaafLetterIssuancePage::class)
        ->call('bukaDetail', $k['groupId'])
        ->call('bukaUnggah', 'stms', $k['student']->id)
        ->set('berkasSurat', KelulusanBaaf::pdf('STMS_final.pdf'))
        ->html();

    // Livewire memulihkan atribut "disabled" yang tercatat saat unggahan dimulai; target berkasSurat tidak boleh
    // lagi memakai wire:loading.attr pada tombol Unggah. Status unggah ditangani Alpine (livewire-upload-*).
    expect($html)->not->toContain('wire:target="berkasSurat,unggah"')
        ->and($html)->toContain('x-on:livewire-upload-finish="mengunggah = false"')
        ->and(preg_match('/<button[^>]*wire:click="unggah"[^>]*>/', $html, $m))->toBe(1)
        ->and($m[0])->not->toContain('disabled="disabled"');
});

it('draf surat (Siap dikirim) dapat ditinjau BAAF lewat Lihat di baris dan di dialog Kirim (temuan demo 40)', function (): void {
    $k = KelulusanBaaf::siapSurat();
    $this->actingAs($k['baaf']);

    Livewire::test(BaafLetterIssuancePage::class)
        ->call('bukaDetail', $k['groupId'])
        ->call('bukaUnggah', 'stms', $k['student']->id)
        ->set('berkasSurat', KelulusanBaaf::pdf('STMS_cek.pdf'))
        ->call('unggah')
        ->assertSee('Siap dikirim')
        ->assertSeeHtml('draf STMS')
        ->call('bukaKirim', 'stms', $k['student']->id)
        ->assertSee('Lihat berkas');

    // Draf hanya untuk BAAF; mahasiswa baru dapat membukanya setelah dikirim.
    $fileId = (int) baris($k, 'stms', $k['student'])->fileId;
    $akses = app(FileAccessService::class);
    expect($akses->canView($fileId, $k['baaf']->id))->toBeTrue()
        ->and($akses->canView($fileId, $k['student']->id))->toBeFalse();
});

it('mengunggah, mengganti, lalu mengirim STMS sehingga menu mahasiswa terbuka', function (): void {
    $k = KelulusanBaaf::siapSurat();
    $this->actingAs($k['baaf']);
    $badgeSebelum = app(LetterIssuance::class)->pendingCount();

    $page = Livewire::test(BaafLetterIssuancePage::class)
        ->call('bukaDetail', $k['groupId'])
        ->call('bukaUnggah', 'stms', $k['student']->id)
        ->set('berkasSurat', KelulusanBaaf::pdf('STMS_awal.pdf'))
        ->call('unggah')
        ->assertHasNoErrors()
        ->assertSet('unggahJenis', null)
        ->assertSee('Siap dikirim')
        ->assertSee('STMS_awal.pdf')
        ->assertSee('Ganti');

    $draft = baris($k, 'stms', $k['student']);
    expect($draft->state)->toBe(LetterRow::DRAFT)->and($draft->number)->toMatch('#^\d+/STMS/FITE/[IVX]+/\d{4}$#');
    expect(app(GraduationOverview::class)->hasLetter($k['student']->id))->toBeFalse();

    $page->call('bukaUnggah', 'stms', $k['student']->id)
        ->set('berkasSurat', KelulusanBaaf::pdf('STMS_revisi.pdf'))
        ->call('unggah')
        ->assertSee('STMS_revisi.pdf');
    $ganti = baris($k, 'stms', $k['student']);
    expect($ganti->fileName)->toBe('STMS_revisi.pdf')->and($ganti->number)->toBe($draft->number);

    $page->call('bukaKirim', 'stms', $k['student']->id)
        ->assertSee('Kirim STMS ke '.$k['student']->name.'?')
        ->assertSee('STMS akan diterbitkan dan dikirim ke mahasiswa. Pastikan nomor dan berkas sudah benar serta sudah ditandatangani di luar sistem.')
        ->assertSee('Nomor '.$draft->number)
        ->assertSee('Ya, kirim')
        ->call('kirim')
        ->assertSet('kirimJenis', null)
        ->assertSee('Terkirim')
        ->assertSee('1/2 terkirim')
        ->assertSee('Lihat');

    $surat = DB::table('graduation_letters')->where('student_id', $k['student']->id)->where('type', 'stms')->first();
    expect($surat->letter_number)->toBe($draft->number)->and((bool) $surat->is_yudisium_ready)->toBeFalse();
    expect(baris($k, 'stms', $k['student'])->state)->toBe(LetterRow::SENT);
    expect(fn () => app(LetterIssuance::class)->upload($k['baaf'], $k['groupId'], $k['student']->id, 'stms', KelulusanBaaf::pdf()))
        ->toThrow(RuleViolationException::class);
    expect(app(LetterIssuance::class)->pendingCount())->toBe($badgeSebelum);

    $this->actingAs($k['student']);
    expect(app(MenuBadgeCounter::class)->counts($k['student'], 'mahasiswa')['kelulusan_terkunci'] ?? null)->toBe(0);
    Livewire::test(StudentGraduationPage::class)
        ->assertDontSee('Menu terkunci')
        ->assertSee($draft->number)
        ->assertSee('Lihat PDF')
        ->assertSee('Belum siap yudisium');

    $this->actingAs($k['student2']);
    Livewire::test(StudentGraduationPage::class)->assertSee('Menu terkunci');
});

it('menandai siap yudisium dan mencatat repositori setelah seluruh STMS dan SKL terkirim', function (): void {
    $k = KelulusanBaaf::siapSurat();
    $service = app(LetterIssuance::class);
    $badgeSebelum = $service->pendingCount();

    expect(terbitkan($k, 'stms', $k['student']))->toBeFalse()
        ->and(terbitkan($k, 'stms', $k['student2']))->toBeFalse();
    expect($service->pendingCount())->toBe($badgeSebelum - 1);
    expect(terbitkan($k, 'skl', $k['student']))->toBeFalse();
    expect(DB::table('repository_entries')->where('ta_group_id', $k['groupId'])->exists())->toBeFalse();
    expect(terbitkan($k, 'skl', $k['student2']))->toBeTrue();

    expect($service->pendingCount())->toBe($badgeSebelum - 2);
    expect(DB::table('graduation_letters')->where('ta_group_id', $k['groupId'])->where('type', 'skl')->pluck('is_yudisium_ready')->all())
        ->toBe([true, true]);
    $arsip = DB::table('repository_entries')->where('ta_group_id', $k['groupId'])->first();
    expect($arsip)->not->toBeNull()->and($arsip->title)->toBe(KelulusanBaaf::JUDUL);
    expect(DB::table('graduation_letters')->where('ta_group_id', $k['groupId'])->where('type', 'skl')->pluck('letter_number')->all())
        ->each->toMatch('#^\d+/SKL-TA/FITE/[IVX]+/\d{4}$#');

    expect(collect($service->queue($k['baaf']))->pluck('groupId'))->not->toContain($k['groupId']);
    expect(collect($service->history($k['baaf']))->pluck('groupId'))->toContain($k['groupId']);

    $this->actingAs($k['baaf']);
    Livewire::test(BaafLetterIssuancePage::class)
        ->assertSee('Siap yudisium')
        ->call('bukaDetail', $k['groupId'])
        ->assertSee('Siap yudisium')
        ->assertDontSee('Proses penerbitan')
        ->assertSee('2/2 terkirim')
        ->assertSee('Semua STMS dan SKL sudah terkirim ke mahasiswa. Kelompok ditandai siap yudisium.');

    $this->actingAs($k['student2']);
    Livewire::test(StudentGraduationPage::class)->assertSee('Siap yudisium')->assertDontSee('Belum siap yudisium')->assertDontSee('Diarsipkan ·');
});

it('tidak menampilkan kelompok yang belum menyelesaikan Sidang TA-II', function (): void {
    $k = KelulusanBaaf::artefakMenunggu();
    $service = app(LetterIssuance::class);

    expect($service->detail($k['baaf'], $k['groupId']))->toBeNull()
        ->and(collect($service->queue($k['baaf']))->pluck('groupId'))->not->toContain($k['groupId']);
    expect(fn () => $service->upload($k['baaf'], $k['groupId'], $k['student']->id, 'stms', KelulusanBaaf::pdf()))
        ->toThrow(RuleViolationException::class);
});

it('menyediakan mode simulasi Penerbitan Surat', function (string $simulasi, array $terlihat): void {
    KelulusanBaaf::artefakMenunggu();
    $this->actingAs(Seed::user(AccountType::Baaf));

    $page = Livewire::withQueryParams(['simulasi' => $simulasi])->test(BaafLetterIssuancePage::class);
    foreach ($terlihat as $teks) {
        $page->assertSee($teks);
    }
})->with([
    'antrean' => ['antrean', ['Menunggu penerbitan surat', 'Pratinjau']],
    'detail' => ['detail', ['Syarat penerbitan', 'Proses penerbitan', 'Unggah berkas']],
    'stms-unggah' => ['stms-unggah', ['Unggah STMS ·', 'siap diunggah', 'Hapus']],
    'stms-kirim' => ['stms-kirim', ['Kirim STMS ke', 'Siap dikirim', 'Ya, kirim']],
    'skl-unggah' => ['skl-unggah', ['Unggah SKL ·', 'SKL sudah dibuat, diberi nomor, dan ditandatangani Prodi di luar sistem.']],
    'skl-kirim' => ['skl-kirim', ['Kirim SKL ke', 'Surat Keterangan Lulus TA', 'Terkirim']],
    'selesai' => ['selesai', ['Siap yudisium', 'Semua STMS dan SKL sudah terkirim ke mahasiswa.']],
]);
