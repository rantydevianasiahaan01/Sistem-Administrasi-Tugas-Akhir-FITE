<?php

declare(strict_types=1);

use App\Contracts\Modul1\Files\FileAccessService;
use App\Models\User;
use App\Modules\Modul2\Features\Assessment\Livewire\ExamRoomPage;
use App\Modules\Modul2\Features\Assessment\Models\AttendanceSheet;
use App\Modules\Modul2\Features\Assessment\Models\FeedbackSheet;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Features\Modul2\Support\RuangUjian;
use Tests\TestCase;

// Temuan demo M08 (14, 16, 21): unggahan yang belum dikirim tersimpan sebagai draf dan tidak hilang.
uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function (): void {
    Storage::fake(config('modul1.files.disk', 'local'));
    $this->withoutVite();
});

function dosenDraf(array $r, string $peran): User
{
    return User::query()->findOrFail($r['lecturers'][$peran]);
}

function pdfDraf(string $nama): UploadedFile
{
    return UploadedFile::fake()->createWithContent($nama, "%PDF-1.4\n%%EOF");
}

function jumlahDraf(array $r, string $jenis): int
{
    return DB::table('assessment_upload_drafts')->where('assessment_schedule_id', $r['scheduleId'])->where('kind', $jenis)->count();
}

it('daftar hadir: draf bertahan setelah Batal dan saat ruang dibuka ulang, lalu terkirim dari draf', function (): void {
    $r = RuangUjian::buat();
    $this->actingAs(dosenDraf($r, 'supervisor_1'));

    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->set('berkas', pdfDraf('hadir-draf.pdf'))
        ->assertSet('tampilkanKonfirmasi', true)
        ->assertSee('Tersimpan sebagai draf')
        ->call('batalKonfirmasi')
        ->assertSet('tampilkanKonfirmasi', false)
        ->assertSee('hadir-draf.pdf')
        ->assertSee('Draf belum dikirim');

    expect(jumlahDraf($r, 'attendance'))->toBe(1)
        ->and(AttendanceSheet::query()->where('assessment_schedule_id', $r['scheduleId'])->count())->toBe(0);

    // Halaman dibuka ulang (mis. setelah meninggalkan Ruang Ujian): draf masih ada dan bisa dikirim.
    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->assertSee('hadir-draf.pdf')
        ->call('lanjutkanDraf', 'attendance')
        ->assertSet('tampilkanKonfirmasi', true)
        ->call('kirim')
        ->assertHasNoErrors()
        ->assertSee('Daftar hadir terkirim.')
        ->assertDontSee('Draf belum dikirim');

    expect(jumlahDraf($r, 'attendance'))->toBe(0)
        ->and(AttendanceSheet::query()->where('assessment_schedule_id', $r['scheduleId'])->count())->toBe(1);
});

it('draf dapat dihapus dan hanya dapat dipratinjau pemiliknya', function (): void {
    $r = RuangUjian::buat();
    $this->actingAs(dosenDraf($r, 'supervisor_1'));

    $c = Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->set('berkas', pdfDraf('hadir-draf.pdf'))
        ->call('batalKonfirmasi');

    $fileId = (int) DB::table('assessment_upload_drafts')->where('assessment_schedule_id', $r['scheduleId'])->value('file_id');
    $akses = app(FileAccessService::class);
    expect($akses->canView($fileId, $r['lecturers']['supervisor_1']))->toBeTrue()
        ->and($akses->canView($fileId, $r['lecturers']['examiner_1']))->toBeFalse();

    $c->call('hapusDraf', 'attendance')
        ->assertSee('Draf dihapus.')
        ->assertDontSee('hadir-draf.pdf');

    expect(jumlahDraf($r, 'attendance'))->toBe(0);
});

it('lembar feedback: draf bertahan per dosen dan terkirim dari draf', function (): void {
    $r = RuangUjian::buat();
    $this->actingAs(dosenDraf($r, 'supervisor_1'));
    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->set('berkas', pdfDraf('hadir.pdf'))->call('kirim')->assertHasNoErrors();

    $this->actingAs(dosenDraf($r, 'examiner_1'));
    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->call('pilihTab', 'pelaksanaan')
        ->set('berkasFeedback', pdfDraf('feedback-draf.pdf'))
        ->call('batalKonfirmasiFeedback');

    expect(jumlahDraf($r, 'feedback'))->toBe(1);

    // Dosen lain tidak melihat draf ini.
    $this->actingAs(dosenDraf($r, 'examiner_2'));
    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->call('pilihTab', 'pelaksanaan')
        ->assertDontSee('feedback-draf.pdf');

    $this->actingAs(dosenDraf($r, 'examiner_1'));
    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->call('pilihTab', 'pelaksanaan')
        ->assertSee('feedback-draf.pdf')
        ->call('kirimFeedback')
        ->assertSee('Lembar feedback terkirim.');

    expect(jumlahDraf($r, 'feedback'))->toBe(0)
        ->and(FeedbackSheet::query()->where('assessment_schedule_id', $r['scheduleId'])->count())->toBe(1);
});
