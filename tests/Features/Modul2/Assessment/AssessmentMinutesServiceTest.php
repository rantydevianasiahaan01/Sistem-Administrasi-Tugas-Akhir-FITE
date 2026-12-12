<?php

declare(strict_types=1);

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Modules\Modul2\Features\Assessment\Data\AssessmentDecision;
use App\Modules\Modul2\Features\Assessment\Data\AssessmentOutcome;
use App\Modules\Modul2\Features\Assessment\Data\MinutesConfirmerRole;
use App\Modules\Modul2\Features\Assessment\Http\Requests\SubmitAssessmentMinutesRequest;
use App\Modules\Modul2\Features\Assessment\Services\AssessmentMinutesService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

uses(TestCase::class);

it('mengunggah berita acara versi pertama ketika penilaian sudah lengkap', function () {
    $service = new AssessmentMinutesService;
    $at = new DateTimeImmutable('2026-12-05T14:00:00+07:00');

    $submission = $service->submit(
        existingDecision: null,
        latestSubmission: null,
        minutesNumber: '  BA-001/FITE/2026  ',
        outcome: AssessmentOutcome::PassedWithRevision,
        fileId: 501,
        pendingAssessorRoles: [],
        submittedBy: 4,
        at: $at,
    );

    expect($submission->version)->toBe(1)
        ->and($submission->minutesNumber)->toBe('BA-001/FITE/2026')
        ->and($submission->outcome)->toBe(AssessmentOutcome::PassedWithRevision)
        ->and($submission->fileId)->toBe(501)
        ->and($submission->submittedBy)->toBe(4)
        ->and($submission->submittedAt)->toEqual($at);
});

it('menolak unggah berita acara bila nomor berita acara kosong (422)', function () {
    $service = new AssessmentMinutesService;

    expect(fn () => $service->submit(
        existingDecision: null,
        latestSubmission: null,
        minutesNumber: '   ',
        outcome: AssessmentOutcome::PassedWithoutRevision,
        fileId: 501,
        pendingAssessorRoles: [],
        submittedBy: 4,
    ))->toThrow(ValidationException::class);
});

it('menolak unggah berita acara bila masih ada penilai yang belum mengunci nilai (409)', function () {
    $service = new AssessmentMinutesService;

    try {
        $service->submit(
            existingDecision: null,
            latestSubmission: null,
            minutesNumber: 'BA-001',
            outcome: AssessmentOutcome::PassedWithoutRevision,
            fileId: 501,
            pendingAssessorRoles: ['Penguji 1', 'Penguji 2'],
            submittedBy: 4,
        );
        $this->fail('Seharusnya melempar RuleViolationException.');
    } catch (RuleViolationException $e) {
        expect($e->reasons[0]->code)->toBe('scores_incomplete')
            ->and($e->reasons[0]->message)->toContain('Penguji 1, Penguji 2');
    }
});

it('mengizinkan unggah ulang sebelum konfirmasi lengkap dan membatalkan konfirmasi versi lama', function () {
    $service = new AssessmentMinutesService;

    $v1 = $service->submit(
        existingDecision: null,
        latestSubmission: null,
        minutesNumber: 'BA-001',
        outcome: AssessmentOutcome::PassedWithRevision,
        fileId: 501,
        pendingAssessorRoles: [],
        submittedBy: 4,
    );

    $partial = $service->confirm(
        existingDecision: null,
        submission: $v1,
        existingConfirmations: [],
        lecturerId: 5,
        lecturerRole: MinutesConfirmerRole::Supervisor2,
    );

    expect($partial->isComplete())->toBeFalse()
        ->and($partial->decision)->toBeNull()
        ->and($partial->pendingRoles)->toBe([MinutesConfirmerRole::Examiner1, MinutesConfirmerRole::Examiner2]);

    $v2 = $service->submit(
        existingDecision: null,
        latestSubmission: $v1,
        minutesNumber: 'BA-001-REV',
        outcome: AssessmentOutcome::PassedWithoutRevision,
        fileId: 502,
        pendingAssessorRoles: [],
        submittedBy: 4,
    );

    expect($v2->version)->toBe(2)
        ->and($v2->fileId)->toBe(502);

    // Konfirmasi v1 dari Pembimbing 2 tidak dihitung untuk v2 sehingga Pembimbing 2 boleh mengonfirmasi v2.
    $reconfirm = $service->confirm(
        existingDecision: null,
        submission: $v2,
        existingConfirmations: [$partial->confirmation],
        lecturerId: 5,
        lecturerRole: MinutesConfirmerRole::Supervisor2,
    );

    expect($reconfirm->isComplete())->toBeFalse()
        ->and($reconfirm->confirmation->version)->toBe(2)
        ->and($reconfirm->pendingRoles)->toBe([MinutesConfirmerRole::Examiner1, MinutesConfirmerRole::Examiner2]);
});

it('membentuk keputusan resmi hanya setelah ketiga dosen wajib mengonfirmasi', function () {
    $service = new AssessmentMinutesService;
    $confirmedAt = new DateTimeImmutable('2026-12-05T15:30:00+07:00');

    $v1 = $service->submit(
        existingDecision: null,
        latestSubmission: null,
        minutesNumber: 'BA-002',
        outcome: AssessmentOutcome::PassedWithRevision,
        fileId: 601,
        pendingAssessorRoles: [],
        submittedBy: 4,
    );

    $c1 = $service->confirm(null, $v1, [], 5, MinutesConfirmerRole::Supervisor2);
    $c2 = $service->confirm(null, $v1, [$c1->confirmation], 6, MinutesConfirmerRole::Examiner1);
    $c3 = $service->confirm(null, $v1, [$c1->confirmation, $c2->confirmation], 7, MinutesConfirmerRole::Examiner2, null, $confirmedAt);

    expect($c1->isComplete())->toBeFalse()
        ->and($c2->isComplete())->toBeFalse()
        ->and($c3->isComplete())->toBeTrue()
        ->and($c3->pendingRoles)->toBe([])
        ->and($c3->decision)->toBeInstanceOf(AssessmentDecision::class)
        ->and($c3->decision?->minutesVersion)->toBe(1)
        ->and($c3->decision?->minutesNumber)->toBe('BA-002')
        ->and($c3->decision?->outcome)->toBe(AssessmentOutcome::PassedWithRevision)
        ->and($c3->decision?->opensRevision())->toBeTrue()
        ->and($c3->decision?->requiresResubmission())->toBeFalse()
        ->and($c3->decision?->decidedBy)->toBe(4)
        ->and($c3->decision?->decidedAt)->toEqual($confirmedAt);
});

it('menandai pengajuan ulang ketika keputusan final adalah Tidak Lulus Dengan Seminar Ulang', function () {
    $service = new AssessmentMinutesService;

    $v1 = $service->submit(null, null, 'BA-003', AssessmentOutcome::FailedRetake, 701, [], 4);
    $c1 = $service->confirm(null, $v1, [], 6, MinutesConfirmerRole::Examiner1, [MinutesConfirmerRole::Examiner1, MinutesConfirmerRole::Examiner2]);
    $c2 = $service->confirm(null, $v1, [$c1->confirmation], 7, MinutesConfirmerRole::Examiner2, [MinutesConfirmerRole::Examiner1, MinutesConfirmerRole::Examiner2]);

    expect($c2->isComplete())->toBeTrue()
        ->and($c2->decision?->outcome->isPassed())->toBeFalse()
        ->and($c2->decision?->opensRevision())->toBeFalse()
        ->and($c2->decision?->requiresResubmission())->toBeTrue();
});

it('menolak konfirmasi ganda oleh dosen atau peran yang sama pada versi yang sama (409)', function () {
    $service = new AssessmentMinutesService;
    $v1 = $service->submit(null, null, 'BA-004', AssessmentOutcome::PassedWithoutRevision, 801, [], 4);
    $c1 = $service->confirm(null, $v1, [], 6, MinutesConfirmerRole::Examiner1);

    try {
        $service->confirm(null, $v1, [$c1->confirmation], 6, MinutesConfirmerRole::Examiner1);
        $this->fail('Seharusnya melempar RuleViolationException.');
    } catch (RuleViolationException $e) {
        expect($e->reasons[0]->code)->toBe('already_confirmed');
    }
});

it('menolak unggah ulang maupun konfirmasi setelah berita acara dikonfirmasi lengkap (409)', function () {
    $service = new AssessmentMinutesService;
    $v1 = $service->submit(null, null, 'BA-005', AssessmentOutcome::PassedWithoutRevision, 901, [], 4);
    $decision = new AssessmentDecision(1, 'BA-005', AssessmentOutcome::PassedWithoutRevision, 4, new DateTimeImmutable('2026-12-05T16:00:00+07:00'));

    try {
        $service->submit($decision, $v1, 'BA-005-REV', AssessmentOutcome::FailedRetake, 902, [], 4);
        $this->fail('Seharusnya melempar RuleViolationException.');
    } catch (RuleViolationException $e) {
        expect($e->reasons[0]->code)->toBe('decision_already_finalized');
    }

    try {
        $service->confirm($decision, $v1, [], 6, MinutesConfirmerRole::Examiner1);
        $this->fail('Seharusnya melempar RuleViolationException.');
    } catch (RuleViolationException $e) {
        expect($e->reasons[0]->code)->toBe('decision_already_finalized');
    }
});

it('memvalidasi SubmitAssessmentMinutesRequest untuk nomor, keputusan, dan PDF maksimal 10 MB', function () {
    $request = new SubmitAssessmentMinutesRequest;

    $valid = Validator::make([
        'minutes_number' => 'BA-006/FITE/2026',
        'outcome' => 'passed_with_revision',
        'file' => UploadedFile::fake()->create('berita-acara.pdf', 512, 'application/pdf'),
    ], $request->rules(), $request->messages());

    expect($valid->passes())->toBeTrue();

    $invalid = Validator::make([
        'minutes_number' => '',
        'outcome' => 'passed',
        'file' => UploadedFile::fake()->create('berita-acara.docx', 512, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
    ], $request->rules(), $request->messages());

    expect($invalid->fails())->toBeTrue()
        ->and($invalid->errors()->has('minutes_number'))->toBeTrue()
        ->and($invalid->errors()->has('outcome'))->toBeTrue()
        ->and($invalid->errors()->has('file'))->toBeTrue();
});
