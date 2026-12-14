<?php

declare(strict_types=1);

use App\Contracts\Modul1\Files\FileAccessService;
use App\Models\User;
use App\Modules\Modul2\Features\Assessment\Livewire\ExamRoomPage;
use App\Modules\Modul2\Features\Assessment\Models\AttendanceSheet;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Features\Modul2\Support\RuangUjian;
use Tests\TestCase;

// PostgreSQL asli (skema dari schema/); RefreshDatabase diblokir, jadi pakai DatabaseTransactions.
uses(TestCase::class, DatabaseTransactions::class);

function pindaianHadir(string $nama = 'hadir.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($nama, "%PDF-1.4\n%%EOF");
}

function sebagai(array $ruang, string $peran): User
{
    return User::query()->findOrFail($ruang['lecturers'][$peran]);
}

beforeEach(function (): void {
    Storage::fake(config('modul1.files.disk', 'local'));
    $this->withoutVite();
});

it('mengarahkan tamu ke halaman login', function (): void {
    $this->get('/ruang-ujian/1')->assertRedirect('/login');
});

it('menampilkan langkah unduh templat dan unggah untuk Ketua Sidang', function (): void {
    $r = RuangUjian::buat();
    $this->actingAs(sebagai($r, 'supervisor_1'));

    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->assertSee('Ruang Ujian TAIF-1')
        ->assertSee('Pembimbing 1 · Ketua Sidang')
        ->assertSee('Tahap Anda saat ini:')
        ->assertSee('Belum dikirim')
        ->assertSee('02__DaH-SEMPRO_TA1-2627.docx')
        ->assertSee('Unggah daftar hadir yang sudah diisi')
        ->assertSee('PDF/JPG/PNG (pindaian) · maks 10 MB');
});

it('menolak mahasiswa dan dosen di luar kelompok', function (): void {
    $r = RuangUjian::buat();

    $this->actingAs($r['student']);
    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])->assertForbidden();

    $lain = RuangUjian::buat();
    $this->actingAs(sebagai($lain, 'supervisor_1'));
    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])->assertForbidden();
});

it('mengembalikan 404 untuk jadwal yang tidak ada', function (): void {
    $r = RuangUjian::buat();
    $this->actingAs(sebagai($r, 'supervisor_1'));

    Livewire::test(ExamRoomPage::class, ['scheduleId' => 999999999])->assertNotFound();
});

it('mewajibkan berkas dan membatasi format pindaian', function (): void {
    $r = RuangUjian::buat();
    $this->actingAs(sebagai($r, 'supervisor_1'));

    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->call('kirim')
        ->assertHasErrors(['berkas' => 'required'])
        ->set('berkas', UploadedFile::fake()->create('hadir.docx', 10))
        ->assertHasErrors(['berkas' => 'mimes'])
        ->assertSet('tampilkanKonfirmasi', false);

    expect(AttendanceSheet::query()->where('assessment_schedule_id', $r['scheduleId'])->count())->toBe(0);
});

it('menyimpan daftar hadir versi 1 ke basis data setelah konfirmasi', function (): void {
    $r = RuangUjian::buat();
    $ketua = sebagai($r, 'supervisor_1');
    $this->actingAs($ketua);

    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->set('berkas', pindaianHadir('hadir-sempro.pdf'))
        ->assertSet('tampilkanKonfirmasi', true)
        ->assertSee('Kirim daftar hadir')
        ->call('kirim')
        ->assertHasNoErrors()
        ->assertSet('tampilkanKonfirmasi', false)
        ->assertSee('Daftar hadir terkirim.')
        ->assertSee('Berkas terkirim')
        ->assertSee('hadir-sempro.pdf')
        ->assertSee('Kiriman ke-1')
        ->assertSee('Unggah ulang');

    $sheet = AttendanceSheet::query()->where('assessment_schedule_id', $r['scheduleId'])->sole();

    expect($sheet->version)->toBe(1)
        ->and($sheet->uploaded_by)->toBe($ketua->id)
        ->and(DB::table('files')->where('id', $sheet->file_id)->value('original_name'))->toBe('hadir-sempro.pdf');
});

it('membuat versi baru saat Ketua Sidang mengunggah ulang', function (): void {
    $r = RuangUjian::buat();
    $this->actingAs(sebagai($r, 'supervisor_1'));

    $halaman = Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->set('berkas', pindaianHadir('pertama.pdf'))->call('kirim')
        ->set('berkas', pindaianHadir('kedua.pdf'))->call('kirim')
        ->assertSee('Kiriman ke-2')
        ->assertSee('kedua.pdf');

    expect(AttendanceSheet::query()->where('assessment_schedule_id', $r['scheduleId'])->orderBy('version')->pluck('version')->all())->toBe([1, 2]);
});

it('menolak unggah dari dosen selain Ketua Sidang', function (): void {
    $r = RuangUjian::buat();

    foreach (['supervisor_2', 'examiner_1', 'examiner_2'] as $peran) {
        $this->actingAs(sebagai($r, $peran));

        // Ditolak sejak berkas dipilih (draf tidak dibuat), bukan baru saat Kirim.
        Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
            ->set('berkas', pindaianHadir())
            ->assertForbidden();
    }

    expect(AttendanceSheet::query()->where('assessment_schedule_id', $r['scheduleId'])->count())->toBe(0)
        ->and(DB::table('assessment_upload_drafts')->where('assessment_schedule_id', $r['scheduleId'])->count())->toBe(0);
});

it('menolak unggah setelah sidang ditutup', function (): void {
    $r = RuangUjian::buat();
    $this->actingAs(sebagai($r, 'supervisor_1'));
    $ketua = $r['lecturers']['supervisor_1'];
    $fileId = (int) DB::table('files')->insertGetId([
        'original_name' => 'ba.pdf', 'stored_name' => 'ba_'.random_int(1000, 9999).'.pdf', 'path' => 'sample/ba.pdf',
        'mime_type' => 'application/pdf', 'size' => 1024, 'checksum_sha256' => hash('sha256', 'ba'.random_int(1, 999999)),
        'version' => 1, 'is_active' => true, 'uploaded_by' => $ketua, 'ta_group_id' => $r['groupId'],
        'stage_id' => $r['stageId'], 'uploaded_at' => now(),
    ]);
    $nomor = 'BA-TEST-'.random_int(100000, 999999);
    $minutesId = (int) DB::table('minutes_submissions')->insertGetId([
        'assessment_schedule_id' => $r['scheduleId'], 'version' => 1, 'minutes_number' => $nomor,
        'outcome' => 'passed_without_revision', 'file_id' => $fileId, 'submitted_by' => $ketua, 'submitted_at' => now(),
    ]);
    DB::table('assessment_results')->insert([
        'assessment_schedule_id' => $r['scheduleId'], 'outcome' => 'passed_without_revision', 'minutes_number' => $nomor,
        'minutes_submission_id' => $minutesId, 'decided_by' => $ketua, 'decided_at' => now(),
    ]);

    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->assertSee('Sidang sudah ditutup; daftar hadir tidak dapat diubah.')
        ->assertDontSee('Pilih berkas')
        ->set('berkas', pindaianHadir())
        ->call('kirim')
        ->assertSee('sidang sudah ditutup');

    expect(AttendanceSheet::query()->where('assessment_schedule_id', $r['scheduleId'])->count())->toBe(0);
});

it('menunjukkan kepada dosen lain bahwa daftar hadir belum dikirim', function (): void {
    $r = RuangUjian::buat();
    $this->actingAs(sebagai($r, 'examiner_1'));

    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->assertSee('Penguji 1 · Ketua Penguji')
        ->assertSee('Menunggu daftar hadir dari Ketua Sidang')
        ->assertDontSee('Pilih berkas')
        ->call('pilihTab', 'pelaksanaan')
        ->assertSee('Menunggu daftar hadir dari Ketua Sidang')
        ->assertSee('Lembar feedback dan penilaian dibuka setelah Ketua Sidang');
});

it('menampilkan kiriman terbaru kepada dosen lain tanpa kontrol unggah', function (): void {
    $r = RuangUjian::buat();
    $this->actingAs(sebagai($r, 'supervisor_1'));
    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->set('berkas', pindaianHadir('hadir-final.pdf'))->call('kirim');

    $this->actingAs(sebagai($r, 'supervisor_2'));

    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->assertSee('Terkirim')
        ->assertSee('hadir-final.pdf')
        ->assertSee('Tinjau ulang')
        ->assertDontSee('Unggah ulang')
        ->assertDontSee('Pilih berkas');
});

it('hanya mengizinkan dosen kelompok membuka berkas daftar hadir', function (): void {
    $r = RuangUjian::buat();
    $this->actingAs(sebagai($r, 'supervisor_1'));
    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->set('berkas', pindaianHadir())->call('kirim');
    $fileId = (int) AttendanceSheet::query()->where('assessment_schedule_id', $r['scheduleId'])->value('file_id');

    $akses = app(FileAccessService::class);
    $lain = sebagai(RuangUjian::buat(), 'supervisor_1');

    expect($akses->canView($fileId, $r['lecturers']['examiner_2']))->toBeTrue()
        ->and($akses->canDownload($fileId, $r['lecturers']['supervisor_2']))->toBeTrue()
        ->and($akses->canView($fileId, $lain->id))->toBeFalse()
        ->and($akses->canView($fileId, $r['student']->id))->toBeFalse();
});

it('merender halaman penuh dengan tab Daftar hadir', function (): void {
    $r = RuangUjian::buat();
    $this->actingAs(sebagai($r, 'supervisor_1'));

    $this->get("/ruang-ujian/{$r['scheduleId']}")->assertOk()->assertSee('Ruang Ujian TAIF-1')->assertSee('Daftar hadir');
});
