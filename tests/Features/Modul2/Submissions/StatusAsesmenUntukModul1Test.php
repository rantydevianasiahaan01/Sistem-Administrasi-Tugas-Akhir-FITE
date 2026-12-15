<?php

declare(strict_types=1);

use App\Contracts\Modul2\Assessment\AssessmentPhase;
use App\Contracts\Modul2\Assessment\AssessmentStatusProvider;
use App\Contracts\Modul2\Assessment\StageAssessmentStatus;
use App\Modules\Modul2\Features\Revisions\Data\RevisionStatus;
use App\Modules\Modul2\Features\Submissions\Services\DatabaseAssessmentStatusProvider;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Features\Modul2\Support\RevisiKelompok;
use Tests\TestCase;

// PB-B55 (T6-13): status hasil per tahap asesmen untuk Modul 1, tanpa data nilai.
uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function (): void {
    Storage::fake(config('modul1.files.disk', 'local'));
    $this->k = RevisiKelompok::buat();
});

function statusSempro(array $k): StageAssessmentStatus
{
    $statuses = app(AssessmentStatusProvider::class)->forGroup($k['groupId']);
    expect($statuses)->toHaveCount(1);

    return $statuses[0];
}

/** Buang hasil sidang dan revisinya sehingga tinggal pengajuan dan jadwal. */
function tanpaHasil(array $k, string $statusPengajuan): void
{
    $k['revision']->delete();
    DB::table('assessment_results')->where('id', $k['revision']->assessment_result_id)->delete();
    DB::table('assessment_submissions')->where('ta_group_id', $k['groupId'])
        ->update(['status' => $statusPengajuan, 'completed_at' => null]);
    DB::table('assessment_schedules')->whereIn('assessment_submission_id', DB::table('assessment_submissions')
        ->where('ta_group_id', $k['groupId'])->pluck('id'))->update([
            'status' => 'published', 'meeting_url' => 'https://meet.example.test/sempro',
            'venue_set_by' => $k['lecturers']['supervisor_1'], 'venue_set_at' => now(),
            'published_by' => $k['lecturers']['supervisor_1'], 'published_at' => now(),
        ]);
}

it('terdaftar sebagai implementasi asli, bukan fallback kosong', function (): void {
    expect(app(AssessmentStatusProvider::class))->toBeInstanceOf(DatabaseAssessmentStatusProvider::class);
});

it('melaporkan Revisi selama perbaikan belum disetujui seluruh dosen', function (): void {
    $s = statusSempro($this->k);

    expect($s->groupId)->toBe($this->k['groupId'])
        ->and($s->phase)->toBe(AssessmentPhase::Revision)
        ->and($s->resultLabel)->toBe('Lulus Dengan Perbaikan')
        ->and($s->scheduledAt)->not->toBeNull();
});

it('melaporkan Selesai setelah revisi disetujui', function (): void {
    $this->k['revision']->forceFill(['status' => RevisionStatus::Completed, 'completed_at' => now()])->save();

    expect(statusSempro($this->k)->phase)->toBe(AssessmentPhase::Completed);
});

it('melaporkan Selesai untuk Lulus Tanpa Perbaikan', function (): void {
    DB::table('assessment_results')->where('id', $this->k['revision']->assessment_result_id)
        ->update(['outcome' => 'passed_without_revision']);

    expect(statusSempro($this->k)->phase)->toBe(AssessmentPhase::Completed);
});

it('tidak menganggap Selesai bila harus seminar ulang', function (): void {
    DB::table('assessment_results')->where('id', $this->k['revision']->assessment_result_id)
        ->update(['outcome' => 'failed_retake']);
    $s = statusSempro($this->k);

    expect($s->phase)->toBe(AssessmentPhase::Held)
        ->and($s->resultLabel)->toBe('Tidak Lulus Dengan Seminar Ulang');
});

it('membedakan diajukan, terjadwal, sudah berlangsung, dan ditolak sebelum ada hasil', function (): void {
    tanpaHasil($this->k, 'scheduled');
    $jadwal = DB::table('assessment_schedules')->whereIn('assessment_submission_id', DB::table('assessment_submissions')
        ->where('ta_group_id', $this->k['groupId'])->pluck('id'));

    (clone $jadwal)->update(['exam_date' => now()->addWeek()->toDateString()]);
    expect(statusSempro($this->k)->phase)->toBe(AssessmentPhase::Scheduled);

    (clone $jadwal)->update(['exam_date' => now()->subWeek()->toDateString()]);
    expect(statusSempro($this->k)->phase)->toBe(AssessmentPhase::Held);

    // Draf jadwal belum dipublikasikan: tanggalnya tidak boleh bocor ke Modul 1.
    (clone $jadwal)->update(['status' => 'drafted']);
    expect(statusSempro($this->k)->phase)->toBe(AssessmentPhase::Submitted)
        ->and(statusSempro($this->k)->scheduledAt)->toBeNull();

    DB::table('assessment_submissions')->where('ta_group_id', $this->k['groupId'])->update(['status' => 'rejected']);
    expect(statusSempro($this->k)->phase)->toBe(AssessmentPhase::NotStarted);
});

it('mengunci hasil banyak kelompok pada id masing-masing; kelompok tanpa pengajuan mendapat daftar kosong', function (): void {
    $hasil = app(AssessmentStatusProvider::class)->forGroups([$this->k['groupId'], 999999999]);

    expect(array_keys($hasil))->toBe([$this->k['groupId'], 999999999])
        ->and($hasil[$this->k['groupId']])->toHaveCount(1)
        ->and($hasil[999999999])->toBe([]);
});
