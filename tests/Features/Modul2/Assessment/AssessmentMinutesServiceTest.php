<?php

declare(strict_types=1);

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Modules\Modul2\Features\Assessment\Data\AssessmentDecision;
use App\Modules\Modul2\Features\Assessment\Data\AssessmentOutcome;
use App\Modules\Modul2\Features\Assessment\Http\Requests\SubmitAssessmentMinutesRequest;
use App\Modules\Modul2\Features\Assessment\Services\AssessmentMinutesService;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

// Validator membutuhkan container Laravel.
uses(TestCase::class);

it('memakai tiga kategori keputusan sesuai ERD Modul 2 v2.0', function () {
    expect(array_map(fn (AssessmentOutcome $o) => $o->value, AssessmentOutcome::cases()))
        ->toBe(['passed_without_revision', 'passed_with_revision', 'failed_retake'])
        ->and(AssessmentOutcome::PassedWithoutRevision->label())->toBe('Lulus Tanpa Perbaikan')
        ->and(AssessmentOutcome::PassedWithRevision->label())->toBe('Lulus Dengan Perbaikan')
        ->and(AssessmentOutcome::FailedRetake->label())->toBe('Tidak Lulus Dengan Seminar Ulang');
});

it('menetapkan keputusan Ketua Sidang bila penilaian lengkap (AC-F08.6-01)', function (AssessmentOutcome $outcome) {
    $at = new DateTimeImmutable('2026-12-05T14:00:00+07:00');
    $decision = (new AssessmentMinutesService)->decide(null, $outcome, [], decidedBy: 11, at: $at);

    expect($decision->outcome)->toBe($outcome)
        ->and($decision->decidedBy)->toBe(11)
        ->and($decision->decidedAt)->toBe($at);
})->with(AssessmentOutcome::cases());

it('menentukan tindak lanjut tiap kategori (AC-F08.6-02, AC-F08.6-03)', function (
    AssessmentOutcome $outcome,
    bool $passed,
    bool $opensRevision,
    bool $requiresResubmission,
) {
    $decision = (new AssessmentMinutesService)->decide(null, $outcome, [], decidedBy: 11);

    expect($outcome->isPassed())->toBe($passed)
        ->and($decision->opensRevision())->toBe($opensRevision)
        ->and($decision->requiresResubmission())->toBe($requiresResubmission);
})->with([
    'lulus tanpa perbaikan' => [AssessmentOutcome::PassedWithoutRevision, true, false, false],
    'lulus dengan perbaikan' => [AssessmentOutcome::PassedWithRevision, true, true, false],
    'tidak lulus, seminar ulang' => [AssessmentOutcome::FailedRetake, false, false, true],
]);

it('menolak keputusan bila penilaian belum lengkap dan menyebut penilainya (409)', function () {
    try {
        (new AssessmentMinutesService)->decide(
            null,
            AssessmentOutcome::PassedWithRevision,
            ['examiner_2', 'supervisor_2'],
            decidedBy: 11,
        );
        $this->fail('Seharusnya melempar RuleViolationException.');
    } catch (RuleViolationException $e) {
        expect($e->httpStatus())->toBe(409)
            ->and($e->reasons[0]->code)->toBe('scores_incomplete')
            ->and($e->reasons[0]->message)->toContain('examiner_2, supervisor_2');
    }
});

it('menolak keputusan kedua untuk jadwal yang sama (409)', function () {
    $existing = new AssessmentDecision(
        AssessmentOutcome::PassedWithoutRevision,
        decidedBy: 11,
        decidedAt: new DateTimeImmutable('2026-12-05T14:00:00+07:00'),
    );

    try {
        (new AssessmentMinutesService)->decide($existing, AssessmentOutcome::FailedRetake, [], decidedBy: 11);
        $this->fail('Seharusnya melempar RuleViolationException.');
    } catch (RuleViolationException $e) {
        expect($e->httpStatus())->toBe(409)
            ->and($e->reasons[0]->code)->toBe('decision_already_made');
    }
});

it('memvalidasi SubmitAssessmentMinutesRequest hanya untuk tiga kategori', function (mixed $outcome, bool $fails) {
    $request = new SubmitAssessmentMinutesRequest;
    $validator = Validator::make(['outcome' => $outcome], $request->rules(), $request->messages());

    expect($validator->fails())->toBe($fails);
})->with([
    'kosong' => [null, true],
    'tidak dikenal' => ['passed', true],
    'lulus tanpa perbaikan' => ['passed_without_revision', false],
    'lulus dengan perbaikan' => ['passed_with_revision', false],
    'seminar ulang' => ['failed_retake', false],
]);
