<?php

declare(strict_types=1);

use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Models\User;
use App\Modules\Modul2\Features\Assessment\Livewire\ExamRoomPage;
use App\Modules\Modul2\Features\Assessment\Models\AssessmentResult;
use App\Modules\Modul2\Features\Assessment\Services\ExamRoomWorkspace;
use App\Modules\Modul2\Features\Revisions\Data\RevisionStatus;
use App\Modules\Modul2\Features\Revisions\Livewire\RevisionRoomPanel;
use App\Modules\Modul2\Features\Revisions\Livewire\StudentRevisionPage;
use App\Modules\Modul2\Features\Revisions\Models\Revision;
use App\Modules\Modul2\Features\Revisions\Services\RevisionListService;
use App\Modules\Modul2\Features\Revisions\Services\RevisionWorkspace;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionDatabaseMirror;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionService;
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

function dosenRev(array $r, string $peran): User
{
    return User::query()->findOrFail($r['lecturers'][$peran]);
}

function pdfRev(string $nama): UploadedFile
{
    return UploadedFile::fake()->createWithContent($nama, "%PDF-1.4\n%%EOF");
}

/** Sampai Ketua Sidang mengirim berita acara dengan hasil tertentu; konfirmasi belum dilakukan. */
function sampaiBeritaAcaraTerkirim(array $r, string $hasil): void
{
    test()->actingAs(dosenRev($r, 'supervisor_1'));
    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])->set('berkas', pdfRev('hadir.pdf'))->call('kirim');

    foreach (['examiner_1', 'examiner_2', 'supervisor_1', 'supervisor_2'] as $peran) {
        test()->actingAs(dosenRev($r, $peran));
        Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])->set('berkasFeedback', pdfRev("fb-{$peran}.pdf"))->call('kirimFeedback');
    }

    test()->actingAs(dosenRev($r, 'supervisor_1'));
    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])->set('berkasBa', pdfRev('ba.pdf'))->set('hasil', $hasil)->call('kirimBa')->assertHasNoErrors();
}

function konfirmasiRev(array $r): void
{
    foreach (['supervisor_2', 'examiner_1', 'examiner_2'] as $peran) {
        test()->actingAs(dosenRev($r, $peran));
        Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])->call('konfirmasiBeritaAcara')->assertHasNoErrors();
    }
}

beforeEach(function (): void {
    Storage::fake(config('modul1.files.disk', 'local'));
    $this->withoutVite();
});

it('membuka revisi otomatis saat berita acara Lulus Dengan Perbaikan dikonfirmasi lengkap', function (): void {
    $r = RuangUjian::buat();
    $notifikasi = Mockery::spy(NotificationService::class);
    app()->instance(NotificationService::class, $notifikasi);
    sampaiBeritaAcaraTerkirim($r, 'passed_with_revision');

    expect(Revision::query()->where('ta_group_id', $r['groupId'])->count())->toBe(0);

    konfirmasiRev($r);

    $hasil = AssessmentResult::query()->where('assessment_schedule_id', $r['scheduleId'])->sole();
    $revisi = Revision::query()->where('assessment_result_id', $hasil->id)->sole();

    expect($revisi->ta_group_id)->toBe($r['groupId'])
        ->and($revisi->status)->toBe(RevisionStatus::InProgress)
        ->and($revisi->due_date)->toBeNull()
        ->and($revisi->completed_at)->toBeNull();

    $notifikasi->shouldHaveReceived('notifyGroup')->twice();
    $notifikasi->shouldHaveReceived('notifyGroup')->withArgs(fn (int $grup, array $peran, NotificationData $data): bool => $grup === $r['groupId'] && $data->type === 'revision_opened' && $data->routeName === 'm2.revisions.index')->once();
    $notifikasi->shouldHaveReceived('notifyGroup')->withArgs(fn (int $grup, array $peran, NotificationData $data): bool => $data->type === 'revision_due_date_needed')->once();
});

it('tidak membuka revisi untuk hasil lulus tanpa perbaikan dan memberi tahu hasilnya', function (): void {
    $r = RuangUjian::buat();
    $notifikasi = Mockery::spy(NotificationService::class);
    app()->instance(NotificationService::class, $notifikasi);
    sampaiBeritaAcaraTerkirim($r, 'passed_without_revision');
    konfirmasiRev($r);

    expect(Revision::query()->where('ta_group_id', $r['groupId'])->count())->toBe(0);
    $notifikasi->shouldHaveReceived('notifyGroup')->once();
    $notifikasi->shouldHaveReceived('notifyGroup')->withArgs(fn (int $grup, array $peran, NotificationData $data): bool => $data->type === 'assessment_decided')->once();
});

it('tidak membuka revisi untuk hasil tidak lulus', function (): void {
    $r = RuangUjian::buat();
    sampaiBeritaAcaraTerkirim($r, 'failed_retake');
    konfirmasiRev($r);

    expect(Revision::query()->where('ta_group_id', $r['groupId'])->count())->toBe(0)
        ->and(AssessmentResult::query()->where('assessment_schedule_id', $r['scheduleId'])->count())->toBe(1);
});

it('menutup percobaan Tidak Lulus agar kelompok dapat mengajukan ulang kegiatan yang sama (DEF-BB-008)', function (): void {
    config(['modul2.mirror_submissions' => true]); // seperti aplikasi; phpunit.xml mematikannya secara bawaan
    $r = RuangUjian::buat();
    $submissionId = (int) DB::table('assessment_schedules')->where('id', $r['scheduleId'])->value('assessment_submission_id');
    $sub = DB::table('assessment_submissions')->where('id', $submissionId)->first(['ta_group_id', 'stage_id', 'attempt_no']);
    expect(app(SubmissionService::class)->findSubmission((int) $sub->ta_group_id, (int) $sub->stage_id)?->isActiveInProgress())->toBeTrue();

    sampaiBeritaAcaraTerkirim($r, 'failed_retake');
    konfirmasiRev($r);

    expect(DB::table('assessment_submissions')->where('id', $submissionId)->value('status'))->toBe('retake_required')
        ->and(app(SubmissionDatabaseMirror::class)->retakeAttempt((int) $sub->ta_group_id, (int) $sub->stage_id))->toBe((int) $sub->attempt_no)
        // Tidak ada lagi pengajuan aktif yang menahan pengajuan ulang ("tidak dapat dikirim ganda").
        ->and(app(SubmissionService::class)->findSubmission((int) $sub->ta_group_id, (int) $sub->stage_id))->toBeNull();
});

it('bersifat idempoten bila revisi untuk keputusan yang sama diminta dua kali', function (): void {
    $r = RuangUjian::buat();
    sampaiBeritaAcaraTerkirim($r, 'passed_with_revision');
    konfirmasiRev($r);

    $hasil = AssessmentResult::query()->where('assessment_schedule_id', $r['scheduleId'])->sole();
    $pertama = Revision::query()->where('assessment_result_id', $hasil->id)->sole();
    $keputusan = app(ExamRoomWorkspace::class)->decision($r['scheduleId']);
    $kedua = app(RevisionWorkspace::class)->openFromDecision($hasil, $keputusan, $r['groupId'], app(RevisionListService::class));

    expect($kedua->id)->toBe($pertama->id)
        ->and(Revision::query()->where('assessment_result_id', $hasil->id)->count())->toBe(1);
});

it('menampilkan revisi yang terbuka pada halaman mahasiswa dengan lembar masukan dosen', function (): void {
    $r = RuangUjian::buat();
    $periode = (int) DB::table('ta_groups')->where('id', $r['groupId'])->value('academic_period_id');
    DB::table('group_members')->insert([
        'ta_group_id' => $r['groupId'], 'student_id' => $r['student']->id,
        'ta_registration_id' => Seed::registration($r['student']->id, $periode, [], 'eligible'),
        'is_active' => true, 'joined_at' => now(),
    ]);
    sampaiBeritaAcaraTerkirim($r, 'passed_with_revision');
    konfirmasiRev($r);

    $this->actingAs($r['student']);

    Livewire::test(StudentRevisionPage::class)
        ->assertSee('Revisi Pasca Seminar Proposal')
        ->assertSee('0/4 respon ditulis')
        ->assertSee('Lulus Dengan Perbaikan')
        ->assertSee('fb-examiner_1.pdf');
});

it('menampilkan ringkasan pada tab Revisi di Ruang Ujian sesuai keadaan', function (): void {
    $r = RuangUjian::buat();
    sampaiBeritaAcaraTerkirim($r, 'passed_with_revision');
    $this->actingAs(dosenRev($r, 'supervisor_1'));

    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->call('pilihTab', 'revisi')
        ->assertSee('Menunggu keputusan sidang');

    konfirmasiRev($r);
    $this->actingAs(dosenRev($r, 'supervisor_1'));

    // Temuan demo 22: tenggat dan persetujuan langsung di tab Revisi, tanpa halaman persetujuan terpisah.
    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->call('pilihTab', 'revisi')
        ->assertSeeLivewire(RevisionRoomPanel::class)
        ->assertDontSee('Buka halaman persetujuan revisi');

    $revisionId = (int) DB::table('revisions as v')->join('assessment_results as a', 'a.id', '=', 'v.assessment_result_id')
        ->where('a.assessment_schedule_id', $r['scheduleId'])->value('v.id');

    Livewire::test(RevisionRoomPanel::class, ['revisionId' => $revisionId])
        ->assertSee('Tenggat revisi')
        ->assertSee('Tetapkan tenggat revisi')
        ->assertSee('Persetujuan revisi')
        ->assertSee('Belum ada kiriman · tenggat belum ditetapkan Ketua Sidang')
        ->assertSee('Belum dikirim mahasiswa')
        ->assertSeeInOrder(['Penguji 1 (Ketua Penguji)', 'Penguji 2 (Anggota Penguji)', 'Pembimbing 1 (Ketua Sidang)', 'Pembimbing 2']);

    $this->actingAs(dosenRev($r, 'examiner_1'));
    Livewire::test(RevisionRoomPanel::class, ['revisionId' => $revisionId])
        ->assertDontSee('Tanggal tenggat revisi')
        ->assertSee('Persetujuan revisi');
});

it('menjelaskan bahwa hasil tanpa perbaikan tidak membuka tahap revisi', function (): void {
    $r = RuangUjian::buat();
    sampaiBeritaAcaraTerkirim($r, 'passed_without_revision');
    konfirmasiRev($r);
    $this->actingAs(dosenRev($r, 'supervisor_1'));

    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->call('pilihTab', 'revisi')
        ->assertSee('tidak membuka tahap revisi');
});
