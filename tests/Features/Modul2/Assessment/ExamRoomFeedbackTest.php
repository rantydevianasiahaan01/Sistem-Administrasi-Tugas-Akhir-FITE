<?php

declare(strict_types=1);

use App\Contracts\Modul1\Files\FileAccessService;
use App\Models\User;
use App\Modules\Modul2\Features\Assessment\Data\FeedbackSheetStatus;
use App\Modules\Modul2\Features\Assessment\Livewire\ExamRoomPage;
use App\Modules\Modul2\Features\Assessment\Models\FeedbackSheet;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;
use Tests\Features\Modul2\Support\RuangUjian;
use Tests\TestCase;

// PostgreSQL asli (skema dari schema/); RefreshDatabase diblokir, jadi pakai DatabaseTransactions.
uses(TestCase::class, DatabaseTransactions::class);

function dosenRuang(array $ruang, string $peran): User
{
    return User::query()->findOrFail($ruang['lecturers'][$peran]);
}

function berkasFeedback(string $nama = 'feedback.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($nama, "%PDF-1.4\n%%EOF");
}

/** Ketua Sidang mengunggah daftar hadir agar lembar feedback terbuka. */
function bukaFeedback(array $ruang): void
{
    test()->actingAs(dosenRuang($ruang, 'supervisor_1'));
    Livewire::test(ExamRoomPage::class, ['scheduleId' => $ruang['scheduleId']])
        ->set('berkas', berkasFeedback('hadir.pdf'))->call('kirim')->assertHasNoErrors();
}

beforeEach(function (): void {
    Storage::fake(config('modul1.files.disk', 'local'));
    $this->withoutVite();
});

it('menahan lembar feedback sampai daftar hadir terkirim', function (): void {
    $r = RuangUjian::buat();
    $this->actingAs(dosenRuang($r, 'examiner_1'));

    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->call('pilihTab', 'pelaksanaan')
        ->assertSee('Menunggu daftar hadir dari Ketua Sidang')
        ->assertDontSee('Lembar feedback penguji')
        ->set('berkasFeedback', berkasFeedback())
        ->call('kirimFeedback')
        ->assertSee('dibuka setelah Ketua Sidang mengunggah daftar hadir');

    expect(FeedbackSheet::query()->where('assessment_schedule_id', $r['scheduleId'])->count())->toBe(0);
});

it('menampilkan kartu lembar feedback dan tabel dosen lain', function (): void {
    $r = RuangUjian::buat();
    bukaFeedback($r);
    $this->actingAs(dosenRuang($r, 'supervisor_1'));

    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->call('pilihTab', 'pelaksanaan')
        ->assertSee('Lembar feedback pembimbing · Pembimbing 1 (Ketua Sidang)')
        ->assertSee('03__Feedback-Pembimbing-SEMPRO_TA1-2627.docx')
        ->assertSee('Belum dikirim')
        ->assertSee('PDF/DOCX · maks 10 MB')
        ->assertSee('Seminar Proposal tidak memiliki nilai angka.')
        ->assertSee('Lembar feedback dosen lain')
        ->assertSeeInOrder(['Penguji 1 (Ketua Penguji)', 'Penguji 2 (Anggota Penguji)', 'Pembimbing 2'])
        ->assertSee('Menunggu');
});

it('menyimpan lembar feedback versi 1 dan memajukan tahap dosen', function (): void {
    $r = RuangUjian::buat();
    bukaFeedback($r);
    $dosen = dosenRuang($r, 'examiner_1');
    $this->actingAs($dosen);

    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->call('pilihTab', 'pelaksanaan')
        ->assertSee('Lembar feedback penguji · Penguji 1 (Ketua Penguji)')
        ->assertSee('Tahap Anda saat ini:')
        ->set('berkasFeedback', berkasFeedback('feedback-p1.pdf'))
        ->assertSet('konfirmasiFeedback', true)
        ->assertSee('Kirim lembar feedback')
        ->call('kirimFeedback')
        ->assertHasNoErrors()
        ->assertSet('konfirmasiFeedback', false)
        ->assertSee('Lembar feedback terkirim.')
        ->assertSee('Berkas terkirim')
        ->assertSee('feedback-p1.pdf')
        ->assertSee('Kiriman ke-1')
        ->assertSee('Keputusan & berita acara');

    $sheet = FeedbackSheet::query()->where('assessment_schedule_id', $r['scheduleId'])->sole();

    expect($sheet->version)->toBe(1)
        ->and($sheet->status)->toBe(FeedbackSheetStatus::Submitted)
        ->and($sheet->lecturer_id)->toBe($dosen->id)
        ->and($sheet->lecturer_role)->toBe('examiner_1')
        ->and($sheet->ta_group_id)->toBe($r['groupId'])
        ->and($sheet->submitted_at)->not->toBeNull()
        ->and(DB::table('files')->where('id', $sheet->feedback_file_id)->value('original_name'))->toBe('feedback-p1.pdf');
});

it('membentuk versi baru saat dosen mengunggah ulang dan menerima DOCX', function (): void {
    $r = RuangUjian::buat();
    bukaFeedback($r);
    $this->actingAs(dosenRuang($r, 'supervisor_2'));

    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->call('pilihTab', 'pelaksanaan')
        ->set('berkasFeedback', berkasFeedback('v1.pdf'))->call('kirimFeedback')
        ->set('berkasFeedback', UploadedFile::fake()->create('v2.docx', 20))->call('kirimFeedback')
        ->assertHasNoErrors()
        ->assertSee('Kiriman ke-2')
        ->assertSee('v2.docx');

    expect(FeedbackSheet::query()->where('assessment_schedule_id', $r['scheduleId'])->orderBy('version')->pluck('version')->all())->toBe([1, 2]);
});

it('mewajibkan berkas dan membatasi format lembar feedback', function (): void {
    $r = RuangUjian::buat();
    bukaFeedback($r);
    $this->actingAs(dosenRuang($r, 'examiner_2'));

    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->call('pilihTab', 'pelaksanaan')
        ->call('kirimFeedback')
        ->assertHasErrors(['berkasFeedback' => 'required'])
        ->set('berkasFeedback', UploadedFile::fake()->create('catatan.txt', 5))
        ->assertHasErrors(['berkasFeedback' => 'mimes'])
        ->assertSet('konfirmasiFeedback', false);

    expect(FeedbackSheet::query()->where('assessment_schedule_id', $r['scheduleId'])->count())->toBe(0);
});

it('menampilkan kiriman dosen lain pada tabel', function (): void {
    $r = RuangUjian::buat();
    bukaFeedback($r);
    $this->actingAs(dosenRuang($r, 'examiner_1'));
    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->set('berkasFeedback', berkasFeedback('milik-p1.pdf'))->call('kirimFeedback');

    $this->actingAs(dosenRuang($r, 'supervisor_1'));

    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->call('pilihTab', 'pelaksanaan')
        ->assertSee('Terkirim')
        ->assertDontSee('>Lihat<', false)
        ->assertDontSee('Tinjau ulang');
});

it('menolak lembar feedback setelah sidang ditutup', function (): void {
    $r = RuangUjian::buat();
    bukaFeedback($r);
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
    $this->actingAs(dosenRuang($r, 'examiner_1'));

    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->call('pilihTab', 'pelaksanaan')
        ->assertSee('Sidang sudah ditutup; lembar feedback tidak dapat diubah.')
        ->assertDontSee('Pilih berkas')
        ->set('berkasFeedback', berkasFeedback())
        ->call('kirimFeedback')
        ->assertSee('sidang sudah ditutup');

    expect(FeedbackSheet::query()->where('assessment_schedule_id', $r['scheduleId'])->count())->toBe(0);
});

it('mengizinkan dosen kelompok dan mahasiswa kelompok membuka berkas feedback', function (): void {
    $r = RuangUjian::buat();
    DB::table('group_members')->insert([
        'ta_group_id' => $r['groupId'], 'student_id' => $r['student']->id,
        'ta_registration_id' => Seed::registration($r['student']->id, (int) DB::table('ta_groups')->where('id', $r['groupId'])->value('academic_period_id'), [], 'eligible'),
        'is_active' => true, 'joined_at' => now(),
    ]);
    bukaFeedback($r);
    $this->actingAs(dosenRuang($r, 'examiner_1'));
    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->set('berkasFeedback', berkasFeedback())->call('kirimFeedback');
    $fileId = (int) FeedbackSheet::query()->where('assessment_schedule_id', $r['scheduleId'])->value('feedback_file_id');

    $akses = app(FileAccessService::class);
    $asing = dosenRuang(RuangUjian::buat(), 'supervisor_1');

    // Temuan demo 19: dosen panitia lain hanya melihat status, bukan isi lembar feedback.
    expect($akses->canView($fileId, $r['lecturers']['examiner_1']))->toBeTrue()
        ->and($akses->canView($fileId, $r['lecturers']['supervisor_1']))->toBeFalse()
        ->and($akses->canView($fileId, $r['lecturers']['supervisor_2']))->toBeFalse()
        ->and($akses->canView($fileId, $r['lecturers']['examiner_2']))->toBeFalse()
        ->and($akses->canView($fileId, $r['student']->id))->toBeTrue()
        ->and($akses->canView($fileId, $asing->id))->toBeFalse();
});

it('tabel feedback dosen lain hanya berisi No, Dosen, dan Status tanpa tautan berkas', function (): void {
    $r = RuangUjian::buat();
    bukaFeedback($r);
    $this->actingAs(dosenRuang($r, 'examiner_1'));
    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->set('berkasFeedback', berkasFeedback())->call('kirimFeedback');

    $this->actingAs(dosenRuang($r, 'supervisor_2'));
    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->call('pilihTab', 'pelaksanaan')
        ->assertSeeInOrder(['Lembar feedback dosen lain', 'No', 'Dosen', 'Status', '1', 'Penguji 1 (Ketua Penguji)', 'Terkirim'])
        ->assertDontSee('>Lihat<', false)
        ->assertDontSee('Gunakan berkas contoh (demo)');
});
