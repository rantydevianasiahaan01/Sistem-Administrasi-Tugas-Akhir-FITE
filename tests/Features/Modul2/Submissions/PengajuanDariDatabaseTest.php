<?php

declare(strict_types=1);

use App\Modules\Modul2\Features\Submissions\Data\SubmissionStatus;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionStore;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Features\Modul2\Support\RuangUjian;
use Tests\TestCase;

// Temuan demo 41: status pengajuan dibaca dari assessment_submissions bila cache kosong atau tertinggal.
uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function (): void {
    config(['modul2.mirror_submissions' => true]);
    app(SubmissionStore::class)->clear();
});

it('memakai pengajuan terjadwal di database walau cache kosong', function (): void {
    $r = RuangUjian::buat();

    $rekaman = app(SubmissionStore::class)->find($r['groupId'], $r['stageId']);

    expect($rekaman)->not->toBeNull()
        ->and($rekaman->status)->toBe(SubmissionStatus::Approved)
        ->and($rekaman->isActiveInProgress())->toBeTrue();
});

it('memetakan status database ke status pengajuan', function (string $db, ?SubmissionStatus $harapan): void {
    $r = RuangUjian::buat();
    DB::table('assessment_submissions')->where('ta_group_id', $r['groupId'])->update(['status' => $db, 'completed_at' => $db === 'completed' ? now() : null]);

    expect(app(SubmissionStore::class)->find($r['groupId'], $r['stageId'])?->status)->toBe($harapan);
})->with([
    'menunggu pembimbing' => ['gate_passed', SubmissionStatus::PendingSupervisor],
    'menunggu koordinator' => ['supervisor_approved', SubmissionStatus::PendingCoordinator],
    'siap dijadwalkan' => ['ready_to_schedule', SubmissionStatus::Approved],
    'selesai' => ['completed', SubmissionStatus::Approved],
    'ditolak' => ['rejected', SubmissionStatus::Rejected],
    'harus mengulang' => ['retake_required', null],
]);

it('tidak memakai database bila pencerminan dimatikan', function (): void {
    config(['modul2.mirror_submissions' => false]);
    $r = RuangUjian::buat();

    expect(app(SubmissionStore::class)->find($r['groupId'], $r['stageId']))->toBeNull();
});
