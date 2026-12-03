<?php

declare(strict_types=1);

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Fakes\FakeConfigurationReader;
use App\Contracts\Modul1\Fakes\SampleData;
use App\Modules\Modul2\Features\Assessment\Data\ClassificationRule;
use App\Modules\Modul2\Features\Assessment\Data\MinutesFollowUp;
use App\Modules\Modul2\Features\Assessment\Data\MinutesOutcome;
use App\Modules\Modul2\Features\Assessment\Data\MinutesPrerequisites;
use App\Modules\Modul2\Features\Assessment\Data\MinutesStatus;
use App\Modules\Modul2\Features\Assessment\Data\StudentDecisionInput;
use App\Modules\Modul2\Features\Assessment\Http\Requests\SubmitAssessmentMinutesRequest;
use App\Modules\Modul2\Features\Assessment\Services\AssessmentMinutesService;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

// ValidationException dan Validator membutuhkan container Laravel.
uses(TestCase::class);

/**
 * @return list<ClassificationRule>
 */
function s1ifClassificationRules(): array
{
    return [
        new ClassificationRule(1, 'Lulus Tanpa Perbaikan', true, false),
        new ClassificationRule(2, 'Lulus Dengan Perbaikan', true, true),
        new ClassificationRule(3, 'Tidak Lulus dengan Seminar/Sidang Ulang', false, false),
        new ClassificationRule(4, 'Tidak Lulus', false, false),
    ];
}

function completeDefensePrerequisites(): MinutesPrerequisites
{
    return new MinutesPrerequisites(
        attendanceSubmitted: true,
        submittedFeedbackRoles: ['supervisor_1', 'supervisor_2', 'examiner_1', 'examiner_2'],
        requiresNumericScores: true,
        allScoresSubmitted: true,
    );
}

it('menolak pengiriman berita acara bila prasyarat belum lengkap (409)', function () {
    $incomplete = new MinutesPrerequisites(
        attendanceSubmitted: false,
        submittedFeedbackRoles: ['supervisor_1', 'examiner_1'],
        requiresNumericScores: true,
        allScoresSubmitted: false,
    );

    try {
        (new AssessmentMinutesService)->assertPrerequisitesMet($incomplete);
        $this->fail('Seharusnya melempar RuleViolationException.');
    } catch (RuleViolationException $e) {
        $codes = array_map(fn ($r) => $r->code, $e->reasons);

        expect($e->httpStatus())->toBe(409)
            ->and($codes)->toBe([
                'attendance_not_submitted',
                'feedback_incomplete',
                'scores_not_submitted',
            ]);
    }
});

it('mengizinkan Seminar Proposal/Hasil tanpa nilai angka bila daftar hadir dan 4 feedback lengkap', function () {
    $seminarPrereq = new MinutesPrerequisites(
        attendanceSubmitted: true,
        submittedFeedbackRoles: ['supervisor_1', 'supervisor_2', 'examiner_1', 'examiner_2'],
        requiresNumericScores: false,
        allScoresSubmitted: false,
    );

    (new AssessmentMinutesService)->assertPrerequisitesMet($seminarPrereq);

    expect(true)->toBeTrue();
});

it('memberikan saran Tidak Lulus bila nilai sementara di bawah 57 dan Lulus bila >= 57', function () {
    $service = new AssessmentMinutesService;
    $rules = s1ifClassificationRules();

    $failSuggestion = $service->suggestClassification(56.9, $rules);
    $passSuggestion = $service->suggestClassification(57.0, $rules);
    $noScoreSuggestion = $service->suggestClassification(null, $rules);

    expect($failSuggestion?->isPassed)->toBeFalse()
        ->and($passSuggestion?->isPassed)->toBeTrue()
        ->and($noScoreSuggestion)->toBeNull();
});

it('memetakan kategori keputusan langsung dari snapshot FakeConfigurationReader', function () {
    $snapshot = (new FakeConfigurationReader)->snapshotForGroup(1);
    $rules = array_map(
        fn ($c) => ClassificationRule::fromResultClassification($c),
        $snapshot->classifications,
    );

    expect($rules)->toHaveCount(3)
        ->and($rules[0]->isPassed)->toBeTrue()
        ->and($rules[0]->requiresRevision)->toBeFalse()
        ->and($rules[1]->isPassed)->toBeTrue()
        ->and($rules[1]->requiresRevision)->toBeTrue()
        ->and($rules[2]->isPassed)->toBeFalse();
});

it('mengirim berita acara seluruh Lulus Tanpa Perbaikan -> CompleteStage', function () {
    $at = new DateTimeImmutable('2026-12-03T14:00:00+07:00');
    $submission = (new AssessmentMinutesService)->submit(
        currentStatus: MinutesStatus::Draft,
        currentVersion: 0,
        prerequisites: completeDefensePrerequisites(),
        decisions: [
            new StudentDecisionInput(SampleData::M1, 1, provisionalScore: 84.5),
            new StudentDecisionInput(SampleData::M2, 1, provisionalScore: 81.0),
        ],
        classificationRules: s1ifClassificationRules(),
        notes: null,
        decidedBy: SampleData::D1,
        at: $at,
    );

    expect($submission->version)->toBe(1)
        ->and($submission->status)->toBe(MinutesStatus::Submitted)
        ->and($submission->outcome)->toBe(MinutesOutcome::Passed)
        ->and($submission->followUp)->toBe(MinutesFollowUp::CompleteStage)
        ->and($submission->pendingEndorsementRoles)->toBe(['supervisor_2', 'examiner_1', 'examiner_2'])
        ->and($submission->historyEntry['action'])->toBe('submit')
        ->and($submission->results)->toHaveCount(2)
        ->and($submission->results[0]->suggestedClassificationId)->toBe(1);
});

it('membuka revisi bila ada mahasiswa Lulus Dengan Perbaikan dan tidak ada yang gagal', function () {
    $submission = (new AssessmentMinutesService)->submit(
        currentStatus: MinutesStatus::Draft,
        currentVersion: 0,
        prerequisites: completeDefensePrerequisites(),
        decisions: [
            new StudentDecisionInput(SampleData::M1, 1, provisionalScore: 84.0),
            new StudentDecisionInput(SampleData::M2, 2, provisionalScore: 76.0),
        ],
        classificationRules: s1ifClassificationRules(),
        notes: 'Perbaiki bab 4 sesuai lembar feedback.',
        decidedBy: SampleData::D1,
    );

    expect($submission->outcome)->toBe(MinutesOutcome::Passed)
        ->and($submission->followUp)->toBe(MinutesFollowUp::OpenRevisions);
});

it('menutup sesi sebagai Gagal bila ada mahasiswa Tidak Lulus dengan catatan', function () {
    $submission = (new AssessmentMinutesService)->submit(
        currentStatus: MinutesStatus::Draft,
        currentVersion: 0,
        prerequisites: completeDefensePrerequisites(),
        decisions: [
            new StudentDecisionInput(SampleData::M1, 1, provisionalScore: 80.0),
            new StudentDecisionInput(SampleData::M2, 3, provisionalScore: 52.0),
        ],
        classificationRules: s1ifClassificationRules(),
        notes: 'Pengujian sistem belum berjalan, wajib sidang ulang.',
        decidedBy: SampleData::D1,
    );

    expect($submission->outcome)->toBe(MinutesOutcome::Failed)
        ->and($submission->followUp)->toBe(MinutesFollowUp::CloseSessionFailed)
        ->and($submission->results[1]->isPassed)->toBeFalse()
        ->and($submission->results[1]->suggestedClassificationId)->toBe(3);
});

it('mewajibkan catatan bila ada keputusan Tidak Lulus (422)', function (?string $notes) {
    (new AssessmentMinutesService)->submit(
        currentStatus: MinutesStatus::Draft,
        currentVersion: 0,
        prerequisites: completeDefensePrerequisites(),
        decisions: [
            new StudentDecisionInput(SampleData::M1, 4, provisionalScore: 48.0),
        ],
        classificationRules: s1ifClassificationRules(),
        notes: $notes,
        decidedBy: SampleData::D1,
    );
})->with([null, '', '   '])->throws(ValidationException::class, 'Catatan atau perbaikan wajib diisi');

it('membuat versi baru saat kirim ulang dari status submitted', function () {
    $resubmission = (new AssessmentMinutesService)->submit(
        currentStatus: MinutesStatus::Submitted,
        currentVersion: 1,
        prerequisites: completeDefensePrerequisites(),
        decisions: [
            new StudentDecisionInput(SampleData::M1, 2, provisionalScore: 78.0),
        ],
        classificationRules: s1ifClassificationRules(),
        notes: 'Revisi minor pada diagram arsitektur.',
        decidedBy: SampleData::D1,
    );

    expect($resubmission->version)->toBe(2)
        ->and($resubmission->historyEntry['action'])->toBe('resubmit')
        ->and($resubmission->historyEntry['from'])->toBe('submitted');
});

it('menolak perubahan berita acara yang sudah terkonfirmasi (409)', function () {
    try {
        (new AssessmentMinutesService)->submit(
            currentStatus: MinutesStatus::Confirmed,
            currentVersion: 1,
            prerequisites: completeDefensePrerequisites(),
            decisions: [new StudentDecisionInput(SampleData::M1, 1)],
            classificationRules: s1ifClassificationRules(),
            notes: null,
            decidedBy: SampleData::D1,
        );
        $this->fail('Seharusnya melempar RuleViolationException.');
    } catch (RuleViolationException $e) {
        expect($e->httpStatus())->toBe(409)
            ->and($e->reasons[0]->code)->toBe('minutes_already_confirmed');
    }
});

it('mengunci keputusan anggota yang sudah lulus pada sesi sebelumnya (carried_over) (409)', function () {
    $service = new AssessmentMinutesService;

    // Tidak diubah -> sah
    $ok = $service->submit(
        currentStatus: MinutesStatus::Draft,
        currentVersion: 0,
        prerequisites: completeDefensePrerequisites(),
        decisions: [
            new StudentDecisionInput(SampleData::M1, 1, carriedOver: true, carriedFromResultId: 99, lockedClassificationId: 1),
            new StudentDecisionInput(SampleData::M2, 2, provisionalScore: 75.0),
        ],
        classificationRules: s1ifClassificationRules(),
        notes: null,
        decidedBy: SampleData::D1,
    );

    expect($ok->results[0]->carriedOver)->toBeTrue()
        ->and($ok->results[0]->carriedFromResultId)->toBe(99);

    // Dicoba diubah -> 409
    try {
        $service->submit(
            currentStatus: MinutesStatus::Draft,
            currentVersion: 0,
            prerequisites: completeDefensePrerequisites(),
            decisions: [
                new StudentDecisionInput(SampleData::M1, 4, carriedOver: true, carriedFromResultId: 99, lockedClassificationId: 1),
            ],
            classificationRules: s1ifClassificationRules(),
            notes: 'Coba ubah hasil lama',
            decidedBy: SampleData::D1,
        );
        $this->fail('Seharusnya melempar RuleViolationException.');
    } catch (RuleViolationException $e) {
        expect($e->httpStatus())->toBe(409)
            ->and($e->reasons[0]->code)->toBe('carried_over_result_locked');
    }
});

it('mengevaluasi konfirmasi empat dosen dan mengaktifkan tindak lanjut saat lengkap', function () {
    $service = new AssessmentMinutesService;

    $partial = $service->evaluateEndorsements(
        currentStatus: MinutesStatus::Submitted,
        plannedFollowUp: MinutesFollowUp::OpenRevisions,
        confirmedRoles: ['supervisor_1', 'examiner_1'],
    );

    expect($partial->isFullyConfirmed)->toBeFalse()
        ->and($partial->status)->toBe(MinutesStatus::Submitted)
        ->and($partial->pendingRoles)->toBe(['supervisor_2', 'examiner_2'])
        ->and($partial->followUp)->toBeNull();

    $complete = $service->evaluateEndorsements(
        currentStatus: MinutesStatus::Submitted,
        plannedFollowUp: MinutesFollowUp::OpenRevisions,
        confirmedRoles: ['supervisor_1', 'supervisor_2', 'examiner_1', 'examiner_2'],
    );

    expect($complete->isFullyConfirmed)->toBeTrue()
        ->and($complete->status)->toBe(MinutesStatus::Confirmed)
        ->and($complete->pendingRoles)->toBe([])
        ->and($complete->followUp)->toBe(MinutesFollowUp::OpenRevisions);
});

it('menolak konfirmasi bila berita acara masih draf (409)', function () {
    try {
        (new AssessmentMinutesService)->evaluateEndorsements(
            currentStatus: MinutesStatus::Draft,
            plannedFollowUp: MinutesFollowUp::CompleteStage,
            confirmedRoles: ['supervisor_1'],
        );
        $this->fail('Seharusnya melempar RuleViolationException.');
    } catch (RuleViolationException $e) {
        expect($e->httpStatus())->toBe(409)
            ->and($e->reasons[0]->code)->toBe('minutes_not_submitted');
    }
});

it('memvalidasi SubmitAssessmentMinutesRequest', function () {
    $request = new SubmitAssessmentMinutesRequest;

    $invalid = Validator::make(['decisions' => []], $request->rules(), $request->messages());
    expect($invalid->fails())->toBeTrue();

    $valid = Validator::make([
        'decisions' => [
            ['student_id' => 1, 'result_classification_id' => 2],
        ],
        'notes' => 'Catatan sidang.',
    ], $request->rules(), $request->messages());

    expect($valid->fails())->toBeFalse();
});
