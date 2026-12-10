<?php

declare(strict_types=1);

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Modules\Modul2\Features\Revisions\Data\RevisionStatus;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Features\Modul1\Support\Seed;
use Tests\Features\Modul2\Support\RevisiKelompok;
use Tests\TestCase;

// Temuan demo 27: pengajuan tahap berikutnya baru terbuka setelah tahap sebelumnya tuntas.
uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function (): void {
    Storage::fake(config('modul1.files.disk', 'local'));
});

/** Kelompok di Seminar Proposal dengan revisi berjalan, ditambah tahap Sidang TA-I. @return array<string, mixed> */
function kelompokDuaTahap(): array
{
    $k = RevisiKelompok::buat();
    $grup = DB::table('ta_groups')->where('id', $k['groupId'])->first(['study_program_id', 'academic_period_id']);
    $k['sempro'] = (int) DB::table('stages')->where('study_program_id', $grup->study_program_id)
        ->where('academic_period_id', $grup->academic_period_id)->where('name', 'Seminar Proposal')->value('id');
    $k['sidang1'] = Seed::stage((int) $grup->study_program_id, (int) $grup->academic_period_id, 'Sidang TA-I', 2, 'ta_1');
    // Tahap kelompok dibaca dari snapshot konfigurasi pada ta_groups.config_snapshot (seperti data asli).
    $snapshot = json_decode((string) DB::table('ta_groups')->where('id', $k['groupId'])->value('config_snapshot'), true) ?: [];
    $snapshot['stages'] = [
        ['id' => $k['sempro'], 'name' => 'Seminar Proposal', 'order' => 1, 'phase' => 'ta_1', 'mode' => 'seminar', 'approval_steps' => ['supervisor_1', 'coordinator']],
        ['id' => $k['sidang1'], 'name' => 'Sidang TA-I', 'order' => 2, 'phase' => 'ta_1', 'mode' => 'sidang', 'approval_steps' => ['supervisor_1', 'coordinator']],
    ];
    DB::table('ta_groups')->where('id', $k['groupId'])->update(['config_snapshot' => json_encode($snapshot)]);

    return $k;
}

function tahapAktif(array $k): int
{
    return app(SubmissionService::class)->activeStageForGroup(app(GroupAccessGate::class)->summary($k['groupId']))->id;
}

function hasilSempro(array $k, string $outcome): void
{
    DB::table('assessment_results')->where('id', $k['revision']->assessment_result_id)->update(['outcome' => $outcome]);
}

it('revisi Seminar Proposal yang belum disetujui seluruh dosen menahan kelompok; pengajuan Sidang TA-I ditolak', function (): void {
    $k = kelompokDuaTahap();

    expect(tahapAktif($k))->toBe($k['sempro']);

    expect(fn () => app(SubmissionService::class)->submit($k['groupId'], $k['sidang1'], $k['student'], null))
        ->toThrow(RuleViolationException::class);
});

it('setelah revisi disetujui seluruh dosen, tahap aktif maju ke Sidang TA-I', function (): void {
    $k = kelompokDuaTahap();
    $k['revision']->forceFill(['status' => RevisionStatus::Completed, 'completed_at' => now()])->save();

    expect(tahapAktif($k))->toBe($k['sidang1']);

    $tahap = collect(app(SubmissionService::class)->stagesForGroup(app(GroupAccessGate::class)->summary($k['groupId'])))
        ->mapWithKeys(fn ($s) => [$s->name => $s->isActive() ? 'active' : ($s->isLocked() ? 'locked' : 'completed')]);
    expect($tahap['Seminar Proposal'])->toBe('completed')
        ->and($tahap['Sidang TA-I'])->toBe('active');
});

it('hasil Lulus Tanpa Perbaikan langsung membuka tahap berikutnya', function (): void {
    $k = kelompokDuaTahap();
    hasilSempro($k, 'passed_without_revision');
    $k['revision']->delete();

    expect(tahapAktif($k))->toBe($k['sidang1']);
});

it('hasil Tidak Lulus menahan kelompok untuk mengulang tahap yang sama', function (): void {
    $k = kelompokDuaTahap();
    hasilSempro($k, 'failed_retake');
    $k['revision']->delete();

    expect(tahapAktif($k))->toBe($k['sempro']);
});
