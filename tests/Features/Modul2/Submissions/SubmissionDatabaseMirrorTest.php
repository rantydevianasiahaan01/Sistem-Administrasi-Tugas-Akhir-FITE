<?php

declare(strict_types=1);

use App\Models\AccountType;
use App\Modules\Modul2\Features\Scheduling\Services\CoordinatorScheduleService;
use App\Modules\Modul2\Features\Submissions\Data\AssessmentSubmissionRecord;
use App\Modules\Modul2\Features\Submissions\Data\SubmissionHistoryEntry;
use App\Modules\Modul2\Features\Submissions\Data\SubmissionStatus;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionDatabaseMirror;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionStore;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Features\Modul1\Support\Seed;
use Tests\TestCase;

// Jembatan M06 → M07: persetujuan di SubmissionStore harus terlihat oleh Penjadwalan yang membaca database.
uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function (): void {
    config(['modul2.mirror_submissions' => true]);
    app(SubmissionStore::class)->clear();
});

afterEach(fn () => app(SubmissionStore::class)->clear());

/** Prodi dengan Koordinator, kelompok TAIF-7 berpembimbing, dan tahap Seminar Proposal. */
function kelompokJembatan(): array
{
    $programId = Seed::program('J'.random_int(10000, 99999));
    $periodId = Seed::period($programId);
    $koordinator = Seed::user(AccountType::Coordinator, $programId);
    $mahasiswa = Seed::user(AccountType::Student, $programId);
    $groupId = Seed::group($programId, $periodId, $koordinator->id, ['version' => 1], 'TAIF-7');
    DB::table('ta_groups')->where('id', $groupId)->update(['current_title' => 'Judul Jembatan', 'is_published' => true, 'published_at' => now()]);
    DB::table('group_members')->insert([
        'ta_group_id' => $groupId, 'student_id' => $mahasiswa->id,
        'ta_registration_id' => Seed::registration($mahasiswa->id, $periodId, [], 'eligible'), 'is_active' => true, 'joined_at' => now(),
    ]);

    return ['groupId' => $groupId, 'stageId' => Seed::stage($programId, $periodId, 'Seminar Proposal'), 'koordinator' => $koordinator, 'mahasiswa' => $mahasiswa];
}

function rekamJembatan(array $k, SubmissionStatus $status, int $attempt = 1): AssessmentSubmissionRecord
{
    return new AssessmentSubmissionRecord(
        id: 1001, groupId: $k['groupId'], stageId: $k['stageId'], attemptNo: $attempt, cycle: 1, status: $status, approvalChain: [],
        submittedBy: $k['mahasiswa']->id, submittedByName: $k['mahasiswa']->name, submittedAt: new DateTimeImmutable('-2 days'),
        history: [new SubmissionHistoryEntry(1, 'Koordinator TA', 'Koordinator TA', 'Pengajuan disetujui', 'success', new DateTimeImmutable)],
    );
}

function statusDb(array $k): ?string
{
    return DB::table('assessment_submissions')->where('ta_group_id', $k['groupId'])->where('stage_id', $k['stageId'])->value('status');
}

it('memetakan status store ke status tabel assessment_submissions', function () {
    expect(SubmissionDatabaseMirror::databaseStatus(SubmissionStatus::Draft))->toBeNull()
        ->and(SubmissionDatabaseMirror::databaseStatus(SubmissionStatus::PendingSupervisor))->toBe('gate_passed')
        ->and(SubmissionDatabaseMirror::databaseStatus(SubmissionStatus::PendingCoordinator))->toBe('supervisor_approved')
        ->and(SubmissionDatabaseMirror::databaseStatus(SubmissionStatus::Approved))->toBe('ready_to_schedule')
        ->and(SubmissionDatabaseMirror::databaseStatus(SubmissionStatus::Rejected))->toBe('rejected');
});

it('persetujuan Koordinator memasukkan kelompok ke antrean Perlu dijadwalkan, lalu Koordinator dapat menjadwalkannya', function () {
    $k = kelompokJembatan();
    $store = app(SubmissionStore::class);
    $jadwal = app(CoordinatorScheduleService::class);

    $store->save(rekamJembatan($k, SubmissionStatus::PendingSupervisor));
    expect(statusDb($k))->toBe('gate_passed')
        ->and($jadwal->queue($k['koordinator']))->toBeEmpty();

    $store->save(rekamJembatan($k, SubmissionStatus::PendingCoordinator));
    expect(statusDb($k))->toBe('supervisor_approved')->and($jadwal->queue($k['koordinator']))->toBeEmpty();

    $store->save(rekamJembatan($k, SubmissionStatus::Approved));
    $antrean = $jadwal->queue($k['koordinator']);
    expect(statusDb($k))->toBe('ready_to_schedule')
        ->and($antrean)->toHaveCount(1)
        ->and($antrean[0]->groupCode)->toBe('TAIF-7')
        ->and(DB::table('assessment_submissions')->where('ta_group_id', $k['groupId'])->count())->toBe(1);

    $item = $jadwal->assign($k['koordinator'], $antrean[0]->submissionId, now()->addDays(10)->toDateString(), '08:00', '10:00');
    expect($item->isScheduled())->toBeTrue()
        ->and($jadwal->queue($k['koordinator']))->toBeEmpty()
        ->and($jadwal->scheduled($k['koordinator']))->toHaveCount(1);
});

it('tidak menurunkan baris yang sudah dijadwalkan di database dan tidak menulis duplikat', function () {
    $k = kelompokJembatan();
    $store = app(SubmissionStore::class);
    $store->save(rekamJembatan($k, SubmissionStatus::Approved));
    DB::table('assessment_submissions')->where('ta_group_id', $k['groupId'])->update(['status' => 'scheduled']);

    $store->save(rekamJembatan($k, SubmissionStatus::Approved));

    expect(statusDb($k))->toBe('scheduled')
        ->and(DB::table('assessment_submissions')->where('ta_group_id', $k['groupId'])->count())->toBe(1);
});

it('pengajuan ditolak dicerminkan sebagai rejected dan draf tidak dicerminkan', function () {
    $k = kelompokJembatan();
    $store = app(SubmissionStore::class);

    $store->save(rekamJembatan($k, SubmissionStatus::Draft));
    expect(statusDb($k))->toBeNull();

    $store->save(rekamJembatan($k, SubmissionStatus::Rejected));
    expect(statusDb($k))->toBe('rejected');
});

it('melewati kelompok yang tidak ada di database tanpa menggagalkan penyimpanan', function () {
    $k = kelompokJembatan();
    $k['groupId'] = 99999999;

    expect(fn () => app(SubmissionStore::class)->save(rekamJembatan($k, SubmissionStatus::Approved)))->not->toThrow(Throwable::class)
        ->and(DB::table('assessment_submissions')->where('ta_group_id', 99999999)->exists())->toBeFalse();
});

it('tidak mencerminkan bila dimatikan lewat config', function () {
    config(['modul2.mirror_submissions' => false]);
    $k = kelompokJembatan();

    app(SubmissionStore::class)->save(rekamJembatan($k, SubmissionStatus::Approved));

    expect(statusDb($k))->toBeNull();
});

it('menyimpan pengajuan ulang sebagai percobaan baru di samping percobaan yang harus diulang (DEF-BB-008)', function () {
    $k = kelompokJembatan();
    $mirror = app(SubmissionDatabaseMirror::class);
    $store = app(SubmissionStore::class);

    $store->save(rekamJembatan($k, SubmissionStatus::Approved));
    expect($mirror->sync(rekamJembatan($k, SubmissionStatus::Approved)))->toBeTrue();
    DB::table('assessment_submissions')->where('ta_group_id', $k['groupId'])->update(['status' => 'retake_required']);

    // Pengajuan lama di cache tidak lagi menahan pengajuan ulang.
    expect($mirror->retakeAttempt($k['groupId'], $k['stageId']))->toBe(1)
        ->and($store->find($k['groupId'], $k['stageId']))->toBeNull();

    expect($mirror->sync(rekamJembatan($k, SubmissionStatus::PendingSupervisor, attempt: 2)))->toBeTrue();
    $baris = DB::table('assessment_submissions')->where('ta_group_id', $k['groupId'])->orderBy('attempt_no')->pluck('status', 'attempt_no')->all();

    expect($baris)->toBe([1 => 'retake_required', 2 => 'gate_passed'])
        ->and($mirror->retakeAttempt($k['groupId'], $k['stageId']))->toBeNull();
});
