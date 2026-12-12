<?php

declare(strict_types=1);

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Modules\Modul2\Features\Submissions\Data\ApprovalStep;
use App\Modules\Modul2\Features\Submissions\Data\SubmissionStatus;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionWorkflow;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

// ValidationException membutuhkan container Laravel (facade Validator).
uses(TestCase::class);

dataset('pending statuses', [
    'pembimbing' => [SubmissionStatus::PendingSupervisor, ApprovalStep::Supervisor],
    'BAAF' => [SubmissionStatus::PendingBaaf, ApprovalStep::Baaf],
    'koordinator' => [SubmissionStatus::PendingCoordinator, ApprovalStep::Coordinator],
]);

it('menolak pengajuan pada langkah berjalan dengan catatan', function (SubmissionStatus $status, ApprovalStep $step) {
    $t = (new SubmissionWorkflow)->reject($status, '  Berkas proposal belum lengkap.  ');

    expect($t->from)->toBe($status)
        ->and($t->to)->toBe(SubmissionStatus::Rejected)
        ->and($t->step)->toBe($step)
        ->and($t->note)->toBe('Berkas proposal belum lengkap.');
})->with('pending statuses');

it('mewajibkan catatan penolakan (422)', function (?string $note) {
    (new SubmissionWorkflow)->reject(SubmissionStatus::PendingBaaf, $note);
})->with([null, '', '   '])->throws(ValidationException::class, 'Catatan penolakan wajib diisi.');

it('menolak penolakan bila tidak sedang menunggu keputusan (409)', function (SubmissionStatus $status) {
    try {
        (new SubmissionWorkflow)->reject($status, 'catatan');
        $this->fail('Seharusnya melempar RuleViolationException.');
    } catch (RuleViolationException $e) {
        expect($e->httpStatus())->toBe(409)
            ->and($e->reasons[0]->code)->toBe('submission_not_pending');
    }
})->with([SubmissionStatus::Draft, SubmissionStatus::Approved, SubmissionStatus::Rejected]);

it('mengembalikan pengajuan ulang ke langkah pertama rantai bawaan', function () {
    $t = (new SubmissionWorkflow)->resubmit(SubmissionStatus::Rejected);

    expect($t->from)->toBe(SubmissionStatus::Rejected)
        ->and($t->to)->toBe(SubmissionStatus::PendingSupervisor)
        ->and($t->step)->toBe(ApprovalStep::Supervisor)
        ->and($t->note)->toBeNull();
});

it('memakai langkah pertama dari rantai konfigurasi', function () {
    $t = (new SubmissionWorkflow)->resubmit(
        SubmissionStatus::Rejected,
        [ApprovalStep::Baaf, ApprovalStep::Coordinator],
        'Sudah diperbaiki.',
    );

    expect($t->to)->toBe(SubmissionStatus::PendingBaaf)
        ->and($t->note)->toBe('Sudah diperbaiki.');
});

it('hanya mengizinkan pengajuan ulang dari status ditolak (409)', function (SubmissionStatus $status) {
    (new SubmissionWorkflow)->resubmit($status);
})->with([
    SubmissionStatus::Draft,
    SubmissionStatus::PendingSupervisor,
    SubmissionStatus::PendingBaaf,
    SubmissionStatus::PendingCoordinator,
    SubmissionStatus::Approved,
])->throws(RuleViolationException::class);

it('menolak rantai approval kosong', function () {
    (new SubmissionWorkflow)->resubmit(SubmissionStatus::Rejected, []);
})->throws(InvalidArgumentException::class);

it('temuan demo 28: pengajuan ulang kembali langsung ke langkah yang menolak', function (ApprovalStep $penolak, SubmissionStatus $tujuan) {
    $t = (new SubmissionWorkflow)->resubmit(
        SubmissionStatus::Rejected,
        [ApprovalStep::Supervisor, ApprovalStep::Baaf, ApprovalStep::Coordinator],
        null,
        $penolak,
    );

    expect($t->to)->toBe($tujuan)->and($t->step)->toBe($penolak);
})->with([
    'pembimbing' => [ApprovalStep::Supervisor, SubmissionStatus::PendingSupervisor],
    'BAAF' => [ApprovalStep::Baaf, SubmissionStatus::PendingBaaf],
    'koordinator' => [ApprovalStep::Coordinator, SubmissionStatus::PendingCoordinator],
]);

it('temuan demo 28: langkah penolak di luar rantai kembali ke langkah pertama', function () {
    $t = (new SubmissionWorkflow)->resubmit(SubmissionStatus::Rejected, null, null, ApprovalStep::Baaf);

    expect($t->to)->toBe(SubmissionStatus::PendingSupervisor);
});
