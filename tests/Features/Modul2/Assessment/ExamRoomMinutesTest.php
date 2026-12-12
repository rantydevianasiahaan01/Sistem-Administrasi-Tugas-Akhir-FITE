<?php

declare(strict_types=1);

use App\Contracts\Modul1\Files\FileAccessService;
use App\Models\User;
use App\Modules\Modul2\Features\Assessment\Data\AssessmentOutcome;
use App\Modules\Modul2\Features\Assessment\Livewire\ExamRoomPage;
use App\Modules\Modul2\Features\Assessment\Models\AssessmentResult;
use App\Modules\Modul2\Features\Assessment\Models\MinutesConfirmation;
use App\Modules\Modul2\Features\Assessment\Models\MinutesSubmission;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;
use Tests\Features\Modul2\Support\RuangUjian;
use Tests\TestCase;

// PostgreSQL asli (skema dari schema/); RefreshDatabase diblokir, jadi pakai DatabaseTransactions.
uses(TestCase::class, DatabaseTransactions::class);

function dosenBa(array $ruang, string $peran): User
{
    return User::query()->findOrFail($ruang['lecturers'][$peran]);
}

function pindaianBa(string $nama = 'berita-acara.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($nama, "%PDF-1.4\n%%EOF");
}

function ruangBa(array $r): Testable
{
    return Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])->call('pilihTab', 'keputusan');
}

/** Daftar hadir terkirim dan keempat lembar feedback terkirim, sehingga Ketua Sidang boleh mengirim berita acara. */
function siapkanBeritaAcara(array $r): void
{
    test()->actingAs(dosenBa($r, 'supervisor_1'));
    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->set('berkas', pindaianBa('hadir.pdf'))->call('kirim')->assertHasNoErrors();

    foreach (['examiner_1', 'examiner_2', 'supervisor_1', 'supervisor_2'] as $peran) {
        test()->actingAs(dosenBa($r, $peran));
        Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
            ->set('berkasFeedback', pindaianBa("fb-{$peran}.pdf"))->call('kirimFeedback')->assertHasNoErrors();
    }
}

function kirimBeritaAcara(array $r, string $hasil = 'passed_with_revision', string $nama = 'ba.pdf'): void
{
    test()->actingAs(dosenBa($r, 'supervisor_1'));
    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->set('berkasBa', pindaianBa($nama))->set('hasil', $hasil)->call('kirimBa')->assertHasNoErrors();
}

function konfirmasiSemua(array $r): void
{
    foreach (['supervisor_2', 'examiner_1', 'examiner_2'] as $peran) {
        test()->actingAs(dosenBa($r, $peran));
        Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])->call('konfirmasiBeritaAcara')->assertHasNoErrors();
    }
}

beforeEach(function (): void {
    Storage::fake(config('modul1.files.disk', 'local'));
    $this->withoutVite();
});

it('menahan tab keputusan sampai daftar hadir terkirim', function (): void {
    $r = RuangUjian::buat();
    $this->actingAs(dosenBa($r, 'examiner_1'));

    ruangBa($r)->assertSee('Menunggu daftar hadir dari Ketua Sidang')->assertDontSee('Berita acara ·');
});

it('menampilkan prasyarat dan menahan unggah sebelum semua lembar feedback terkirim', function (): void {
    $r = RuangUjian::buat();
    $this->actingAs(dosenBa($r, 'supervisor_1'));
    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])->set('berkas', pindaianBa('hadir.pdf'))->call('kirim');

    ruangBa($r)
        ->assertSee('Keputusan & Berita Acara')
        ->assertSee('Lembar feedback Penguji 1 (Ketua Penguji)')
        ->assertSee('Belum dikirim')
        ->assertSee('Berita acara dikirim setelah seluruh lembar feedback dosen terkirim')
        ->assertDontSee('Pilih berkas')
        ->set('berkasBa', pindaianBa())
        ->call('kirimBa')
        ->assertSee('menunggu: Penguji 1');

    expect(MinutesSubmission::query()->where('assessment_schedule_id', $r['scheduleId'])->count())->toBe(0);
});

it('menyimpan berita acara versi 1 bernomor otomatis oleh Ketua Sidang', function (): void {
    $r = RuangUjian::buat();
    siapkanBeritaAcara($r);
    $this->actingAs(dosenBa($r, 'supervisor_1'));

    ruangBa($r)
        ->assertSee('Unggah berita acara yang sudah diisi')
        ->assertSee('05__BA-SEMPRO_TA1-2627.docx')
        ->set('berkasBa', pindaianBa('ba-sempro.pdf'))
        ->assertSet('konfirmasiBa', true)
        ->assertSee('Kirim berita acara')
        ->assertSee('Hasil sesuai berita acara')
        ->call('kirimBa')
        ->assertHasNoErrors()
        ->assertSet('konfirmasiBa', false)
        ->assertSee('Berita acara terkirim.')
        ->assertSee('Lulus Dengan Perbaikan')
        ->assertSee('ba-sempro.pdf')
        ->assertSee('1/4 konfirmasi')
        ->assertSee('Pengirim')
        ->assertSee('Lihat berita acara');

    $ba = MinutesSubmission::query()->where('assessment_schedule_id', $r['scheduleId'])->sole();

    expect($ba->version)->toBe(1)
        ->and($ba->outcome)->toBe(AssessmentOutcome::PassedWithRevision)
        ->and($ba->submitted_by)->toBe($r['lecturers']['supervisor_1'])
        ->and($ba->minutes_number)->toMatch('/^\d{3}\/BA-SEMPRO\/RU\d+\/[IVX]+\/\d{4}$/')
        ->and(DB::table('files')->where('id', $ba->file_id)->value('original_name'))->toBe('ba-sempro.pdf')
        ->and(AssessmentResult::query()->where('assessment_schedule_id', $r['scheduleId'])->exists())->toBeFalse();
});

it('mewajibkan berkas dan hasil serta membatasi format berita acara', function (): void {
    $r = RuangUjian::buat();
    siapkanBeritaAcara($r);
    $this->actingAs(dosenBa($r, 'supervisor_1'));

    ruangBa($r)
        ->call('kirimBa')
        ->assertHasErrors(['berkasBa' => 'required'])
        ->set('berkasBa', UploadedFile::fake()->create('ba.docx', 5))
        ->assertHasErrors(['berkasBa' => 'mimes'])
        ->set('berkasBa', pindaianBa())
        ->set('hasil', 'tidak-ada')
        ->call('kirimBa')
        ->assertHasErrors(['hasil' => 'in']);

    expect(MinutesSubmission::query()->where('assessment_schedule_id', $r['scheduleId'])->count())->toBe(0);
});

it('membentuk versi baru dengan nomor sama dan membatalkan konfirmasi versi lama', function (): void {
    $r = RuangUjian::buat();
    siapkanBeritaAcara($r);
    kirimBeritaAcara($r, nama: 'v1.pdf');

    $this->actingAs(dosenBa($r, 'examiner_1'));
    ruangBa($r)->call('konfirmasiBeritaAcara');
    expect(MinutesConfirmation::query()->count())->toBe(1);

    kirimBeritaAcara($r, 'passed_without_revision', 'v2.pdf');

    $versi = MinutesSubmission::query()->where('assessment_schedule_id', $r['scheduleId'])->orderBy('version')->get();
    expect($versi->pluck('version')->all())->toBe([1, 2])
        ->and($versi[1]->minutes_number)->toBe($versi[0]->minutes_number)
        ->and($versi[1]->outcome)->toBe(AssessmentOutcome::PassedWithoutRevision);

    $this->actingAs(dosenBa($r, 'examiner_1'));
    ruangBa($r)->assertSee('1/4 konfirmasi')->assertSee('Konfirmasi berita acara')->assertSee('v2.pdf');
});

it('menetapkan keputusan setelah semua dosen mengonfirmasi dan menutup sidang', function (): void {
    $r = RuangUjian::buat();
    siapkanBeritaAcara($r);
    kirimBeritaAcara($r);
    konfirmasiSemua($r);

    $hasil = AssessmentResult::query()->where('assessment_schedule_id', $r['scheduleId'])->sole();
    $ba = MinutesSubmission::query()->where('assessment_schedule_id', $r['scheduleId'])->sole();

    expect($hasil->outcome)->toBe(AssessmentOutcome::PassedWithRevision)
        ->and($hasil->minutes_number)->toBe($ba->minutes_number)
        ->and($hasil->minutes_submission_id)->toBe($ba->id)
        ->and($hasil->decided_by)->toBe($r['lecturers']['supervisor_1'])
        ->and(MinutesConfirmation::query()->where('minutes_submission_id', $ba->id)->count())->toBe(3);

    $this->actingAs(dosenBa($r, 'supervisor_1'));
    ruangBa($r)
        ->assertSee('4/4 konfirmasi')
        ->assertSee('Berita acara sudah dikonfirmasi lengkap; tidak dapat diunggah ulang.')
        ->assertDontSee('Unggah ulang')
        ->set('berkasBa', pindaianBa())
        ->call('kirimBa')
        ->assertSee('sudah dikonfirmasi lengkap');
});

it('tidak membuka revisi bila hasil lulus tanpa perbaikan', function (): void {
    $r = RuangUjian::buat();
    siapkanBeritaAcara($r);
    kirimBeritaAcara($r, 'passed_without_revision');
    konfirmasiSemua($r);

    $this->actingAs(dosenBa($r, 'examiner_2'));
    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->call('pilihTab', 'keputusan')
        ->assertSee('Terkonfirmasi')
        ->assertDontSee('wire:click="konfirmasiBeritaAcara"', false);

    expect(AssessmentResult::query()->where('assessment_schedule_id', $r['scheduleId'])->value('outcome'))->toBe(AssessmentOutcome::PassedWithoutRevision);
});

it('menolak konfirmasi ganda dan konfirmasi oleh Ketua Sidang', function (): void {
    $r = RuangUjian::buat();
    siapkanBeritaAcara($r);
    kirimBeritaAcara($r);

    $this->actingAs(dosenBa($r, 'examiner_1'));
    ruangBa($r)->call('konfirmasiBeritaAcara')->call('konfirmasiBeritaAcara')->assertSee('sudah mengonfirmasi');
    expect(MinutesConfirmation::query()->count())->toBe(1);

    $this->actingAs(dosenBa($r, 'supervisor_1'));
    ruangBa($r)->call('konfirmasiBeritaAcara')->assertForbidden();
    expect(MinutesConfirmation::query()->count())->toBe(1);
});

it('menolak pengiriman berita acara oleh dosen selain Ketua Sidang', function (): void {
    $r = RuangUjian::buat();
    siapkanBeritaAcara($r);

    foreach (['supervisor_2', 'examiner_1', 'examiner_2'] as $peran) {
        $this->actingAs(dosenBa($r, $peran));
        // Ditolak sejak berkas dipilih (draf tidak dibuat), dan kirimBa tanpa berkas pun ditolak.
        ruangBa($r)->set('berkasBa', pindaianBa())->assertForbidden();
        ruangBa($r)->call('kirimBa')->assertForbidden();
    }

    expect(MinutesSubmission::query()->where('assessment_schedule_id', $r['scheduleId'])->count())->toBe(0)
        ->and(DB::table('assessment_upload_drafts')->where('assessment_schedule_id', $r['scheduleId'])->where('kind', 'minutes')->count())->toBe(0);
});

it('menunggu berita acara pada tampilan dosen lain sebelum dikirim', function (): void {
    $r = RuangUjian::buat();
    siapkanBeritaAcara($r);
    $this->actingAs(dosenBa($r, 'supervisor_2'));

    ruangBa($r)->assertSee('Menunggu berita acara dari Ketua Sidang')->assertDontSee('Konfirmasi berita acara');
});

it('menahan berita acara tahap bernilai sampai penilaian terkunci', function (): void {
    $r = RuangUjian::buat();
    DB::table('stages')->where('id', $r['stageId'])->update(['name' => 'Sidang TA-II']);
    siapkanBeritaAcara($r);
    $this->actingAs(dosenBa($r, 'supervisor_1'));

    ruangBa($r)->set('berkasBa', pindaianBa())->call('kirimBa')->assertSee('seluruh nilai dosen terkunci');

    expect(MinutesSubmission::query()->where('assessment_schedule_id', $r['scheduleId'])->count())->toBe(0);
});

it('mengizinkan dosen dan mahasiswa kelompok membuka berkas berita acara', function (): void {
    $r = RuangUjian::buat();
    $periode = (int) DB::table('ta_groups')->where('id', $r['groupId'])->value('academic_period_id');
    DB::table('group_members')->insert([
        'ta_group_id' => $r['groupId'], 'student_id' => $r['student']->id,
        'ta_registration_id' => Seed::registration($r['student']->id, $periode, [], 'eligible'),
        'is_active' => true, 'joined_at' => now(),
    ]);
    siapkanBeritaAcara($r);
    kirimBeritaAcara($r);
    $fileId = (int) MinutesSubmission::query()->where('assessment_schedule_id', $r['scheduleId'])->value('file_id');

    $akses = app(FileAccessService::class);
    $asing = dosenBa(RuangUjian::buat(), 'supervisor_1');

    expect($akses->canView($fileId, $r['lecturers']['examiner_2']))->toBeTrue()
        ->and($akses->canView($fileId, $r['student']->id))->toBeTrue()
        ->and($akses->canView($fileId, $asing->id))->toBeFalse();
});

it('memajukan tahap dan tab Revisi untuk Ketua Sidang setelah mengirim', function (): void {
    $r = RuangUjian::buat();
    siapkanBeritaAcara($r);
    $this->actingAs(dosenBa($r, 'supervisor_1'));

    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->assertSee('Keputusan & berita acara');

    kirimBeritaAcara($r);

    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->assertSeeInOrder(['Tahap Anda saat ini:', 'Revisi']);
});

// Temuan demo 21: draf berita acara beserta hasil yang dipilih.
it('berita acara: draf menyimpan berkas dan hasil yang dipilih, dipulihkan saat ruang dibuka ulang', function (): void {
    $r = RuangUjian::buat();
    siapkanBeritaAcara($r);
    $this->actingAs(dosenBa($r, 'supervisor_1'));

    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->call('pilihTab', 'keputusan')
        ->set('berkasBa', pindaianBa('ba-draf.pdf'))
        ->assertSet('konfirmasiBa', true)
        ->set('hasil', 'passed_without_revision')
        ->call('batalKonfirmasiBa');

    expect(DB::table('assessment_upload_drafts')->where('assessment_schedule_id', $r['scheduleId'])->where('kind', 'minutes')->value('outcome'))
        ->toBe('passed_without_revision');

    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->assertSet('hasil', 'passed_without_revision')
        ->call('pilihTab', 'keputusan')
        ->assertSee('ba-draf.pdf')
        ->call('lanjutkanDraf', 'minutes')
        ->call('kirimBa')
        ->assertSee('Berita acara terkirim.');

    expect(DB::table('assessment_upload_drafts')->where('assessment_schedule_id', $r['scheduleId'])->where('kind', 'minutes')->count())->toBe(0)
        ->and(MinutesSubmission::query()->where('assessment_schedule_id', $r['scheduleId'])->count())->toBe(1);
});

it('temuan demo 29: tombol Konfirmasi berita acara meminta konfirmasi lebih dulu', function (): void {
    $r = RuangUjian::buat();
    siapkanBeritaAcara($r);
    kirimBeritaAcara($r);

    $this->actingAs(dosenBa($r, 'examiner_1'));
    ruangBa($r)->assertSeeHtml('wire:click="konfirmasiBeritaAcara" wire:confirm="Berita acara sudah sesuai? Konfirmasi Anda akan tercatat."');
});
