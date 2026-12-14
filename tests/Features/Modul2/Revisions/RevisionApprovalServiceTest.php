<?php

declare(strict_types=1);

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Fakes\SampleData;
use App\Modules\Modul2\Features\Revisions\Data\RevisionApprovalDecision;
use App\Modules\Modul2\Features\Revisions\Data\RevisionStatus;
use App\Modules\Modul2\Features\Revisions\Http\Requests\ApproveRevisionRequest;
use App\Modules\Modul2\Features\Revisions\Http\Requests\RequestRevisionChangesRequest;
use App\Modules\Modul2\Features\Revisions\Services\RevisionApprovalService;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

// ValidationException dan Validator membutuhkan container Laravel.
uses(TestCase::class);

it('mencatat persetujuan sebagian dan menjaga status in_progress sampai keempat dosen setuju', function () {
    $at = new DateTimeImmutable('2026-12-03T15:00:00+07:00');
    $result = (new RevisionApprovalService)->approve(
        currentStatus: RevisionStatus::InProgress,
        hasSubmission: true,
        lecturerRole: 'examiner_1',
        lecturerId: SampleData::D1,
        existingDecisionsByRole: [
            'supervisor_1' => RevisionApprovalDecision::Approved,
        ],
        note: '  Bab 4 sudah sesuai masukan.  ',
        at: $at,
    );

    expect($result->from)->toBe(RevisionStatus::InProgress)
        ->and($result->to)->toBe(RevisionStatus::InProgress)
        ->and($result->decision)->toBe(RevisionApprovalDecision::Approved)
        ->and($result->note)->toBe('Bab 4 sudah sesuai masukan.')
        ->and($result->isCompleted)->toBeFalse()
        ->and($result->requiresNewRound)->toBeFalse()
        ->and($result->completedAt)->toBeNull()
        ->and($result->approvedRoles)->toBe(['supervisor_1', 'examiner_1'])
        ->and($result->pendingRoles)->toBe(['supervisor_2', 'examiner_2'])
        ->and($result->historyEntry['action'])->toBe('approve_revision');
});

it('menyelesaikan revisi (completed) saat dosen keempat menyetujui', function () {
    $at = new DateTimeImmutable('2026-12-03T16:00:00+07:00');
    $result = (new RevisionApprovalService)->approve(
        currentStatus: RevisionStatus::InProgress,
        hasSubmission: true,
        lecturerRole: 'examiner_2',
        lecturerId: SampleData::D2,
        existingDecisionsByRole: [
            'supervisor_1' => RevisionApprovalDecision::Approved,
            'supervisor_2' => RevisionApprovalDecision::Approved,
            'examiner_1' => RevisionApprovalDecision::Approved,
        ],
        note: null,
        at: $at,
    );

    expect($result->to)->toBe(RevisionStatus::Completed)
        ->and($result->isCompleted)->toBeTrue()
        ->and($result->pendingRoles)->toBe([])
        ->and($result->approvedRoles)->toBe(['supervisor_1', 'supervisor_2', 'examiner_1', 'examiner_2'])
        ->and($result->completedAt)->toBe($at)
        ->and($result->note)->toBeNull()
        ->and($result->historyEntry['to'])->toBe('completed');
});

it('mengembalikan revisi dengan catatan wajib dan membuka putaran baru', function () {
    $at = new DateTimeImmutable('2026-12-03T15:30:00+07:00');
    $result = (new RevisionApprovalService)->requestChanges(
        currentStatus: RevisionStatus::InProgress,
        hasSubmission: true,
        lecturerRole: 'examiner_1',
        lecturerId: SampleData::D1,
        note: '  Tabel hasil pengujian masih kurang skenario negatif.  ',
        existingDecisionsByRole: [
            'supervisor_1' => RevisionApprovalDecision::Approved,
        ],
        at: $at,
    );

    expect($result->from)->toBe(RevisionStatus::InProgress)
        ->and($result->to)->toBe(RevisionStatus::Returned)
        ->and($result->decision)->toBe(RevisionApprovalDecision::Returned)
        ->and($result->note)->toBe('Tabel hasil pengujian masih kurang skenario negatif.')
        ->and($result->isCompleted)->toBeFalse()
        ->and($result->requiresNewRound)->toBeTrue()
        ->and($result->completedAt)->toBeNull()
        ->and($result->historyEntry['action'])->toBe('return_revision')
        ->and($result->historyEntry['to'])->toBe('returned');
});

it('mewajibkan catatan saat mengembalikan revisi (422)', function (?string $note) {
    (new RevisionApprovalService)->requestChanges(
        currentStatus: RevisionStatus::InProgress,
        hasSubmission: true,
        lecturerRole: 'examiner_1',
        lecturerId: SampleData::D1,
        note: $note,
    );
})->with([null, '', '   '])->throws(ValidationException::class, 'Catatan pengembalian revisi wajib diisi.');

it('menolak keputusan bila revisi dikembalikan atau sudah selesai (409)', function (RevisionStatus $status) {
    try {
        (new RevisionApprovalService)->approve($status, true, 'examiner_1', SampleData::D1);
        $this->fail('Seharusnya melempar RuleViolationException.');
    } catch (RuleViolationException $e) {
        expect($e->httpStatus())->toBe(409)
            ->and($e->reasons[0]->code)->toBe('revision_not_submitted');
    }
})->with([RevisionStatus::Returned, RevisionStatus::Completed]);

it('menolak keputusan bila mahasiswa belum mengunggah dokumen revisi (409)', function () {
    try {
        (new RevisionApprovalService)->approve(RevisionStatus::InProgress, false, 'examiner_1', SampleData::D1);
        $this->fail('Seharusnya melempar RuleViolationException.');
    } catch (RuleViolationException $e) {
        expect($e->httpStatus())->toBe(409)
            ->and($e->reasons[0]->code)->toBe('revision_not_submitted');
    }
});

it('memakai tiga status revisi sesuai ERD Modul 2', function () {
    expect(array_map(fn (RevisionStatus $s) => $s->value, RevisionStatus::cases()))
        ->toBe(['in_progress', 'returned', 'completed']);
});

it('menolak peran dosen yang bukan penyetuju revisi (409)', function () {
    try {
        (new RevisionApprovalService)->approve(RevisionStatus::InProgress, true, 'coordinator', SampleData::D1);
        $this->fail('Seharusnya melempar RuleViolationException.');
    } catch (RuleViolationException $e) {
        expect($e->httpStatus())->toBe(409)
            ->and($e->reasons[0]->code)->toBe('invalid_approver_role');
    }
});

it('menolak keputusan ganda oleh peran yang sama pada putaran berjalan (409)', function () {
    try {
        (new RevisionApprovalService)->approve(
            currentStatus: RevisionStatus::InProgress,
            hasSubmission: true,
            lecturerRole: 'supervisor_1',
            lecturerId: SampleData::D1,
            existingDecisionsByRole: [
                'supervisor_1' => RevisionApprovalDecision::Approved,
            ],
        );
        $this->fail('Seharusnya melempar RuleViolationException.');
    } catch (RuleViolationException $e) {
        expect($e->httpStatus())->toBe(409)
            ->and($e->reasons[0]->code)->toBe('already_decided_in_round');
    }
});

it('memvalidasi ApproveRevisionRequest dan RequestRevisionChangesRequest', function () {
    $approveReq = new ApproveRevisionRequest;
    expect(Validator::make([], $approveReq->rules(), $approveReq->messages())->fails())->toBeFalse();

    $returnReq = new RequestRevisionChangesRequest;
    $invalidReturn = Validator::make(['note' => ''], $returnReq->rules(), $returnReq->messages());
    expect($invalidReturn->fails())->toBeTrue()
        ->and($invalidReturn->errors()->first('note'))->toBe('Catatan pengembalian revisi wajib diisi.');

    $validReturn = Validator::make(['note' => 'Lengkapi lampiran pengujian.'], $returnReq->rules(), $returnReq->messages());
    expect($validReturn->fails())->toBeFalse();
});
