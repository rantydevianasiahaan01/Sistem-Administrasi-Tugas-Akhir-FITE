<?php

declare(strict_types=1);

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Modules\Modul2\Features\Assessment\Data\AssessmentDecision;
use App\Modules\Modul2\Features\Assessment\Data\AssessmentOutcome;
use App\Modules\Modul2\Features\Assessment\Services\FeedbackSheetService;
use App\Modules\Modul2\Features\Revisions\Data\RevisionStatus;
use App\Modules\Modul2\Features\Revisions\Services\RevisionListService;

it('membuka daftar revisi otomatis untuk keputusan Lulus Dengan Perbaikan dengan versi feedback terbaru', function () {
    $feedbackService = new FeedbackSheetService;
    $revisionService = new RevisionListService($feedbackService);

    $d1v1 = $feedbackService->submit(null, 4, 'supervisor_1', 'revisi bab 1', 101);
    $d1v2 = $feedbackService->submit($d1v1, 4, 'supervisor_1', 'revisi bab 1-2', 102);
    $d1v3Draft = $feedbackService->saveDraft($d1v2, 4, 'supervisor_1', 'draf belum dikirim', null);
    $d2v1 = $feedbackService->submit(null, 6, 'examiner_1', null, 103);

    $decision = new AssessmentDecision(
        minutesVersion: 1,
        minutesNumber: 'BA-010',
        outcome: AssessmentOutcome::PassedWithRevision,
        decidedBy: 4,
        decidedAt: new DateTimeImmutable('2026-12-05T15:00:00+07:00'),
    );

    $openedAt = new DateTimeImmutable('2026-12-05T15:00:01+07:00');
    $revision = $revisionService->openFromDecision(
        assessmentResultId: 100,
        taGroupId: 1,
        decision: $decision,
        feedbackSheets: [$d1v1, $d1v2, $d1v3Draft, $d2v1],
        existing: null,
        at: $openedAt,
    );

    expect($revision->assessmentResultId)->toBe(100)
        ->and($revision->taGroupId)->toBe(1)
        ->and($revision->status)->toBe(RevisionStatus::InProgress)
        ->and($revision->dueDate)->toBeNull()
        ->and($revision->dueSetBy)->toBeNull()
        ->and($revision->dueSetAt)->toBeNull()
        ->and($revision->openedAt)->toEqual($openedAt)
        ->and($revision->feedbackSheets)->toHaveCount(2)
        ->and($revision->feedbackSheets[0])->toEqual($d1v2)
        ->and($revision->feedbackSheets[1])->toEqual($d2v1);
});

it('menolak membuka daftar revisi untuk keputusan yang tidak memerlukan revisi (409)', function (AssessmentOutcome $outcome) {
    $service = new RevisionListService;
    $decision = new AssessmentDecision(1, 'BA-011', $outcome, 4, new DateTimeImmutable('2026-12-05T15:00:00+07:00'));

    try {
        $service->openFromDecision(100, 1, $decision, []);
        $this->fail('Seharusnya melempar RuleViolationException.');
    } catch (RuleViolationException $e) {
        expect($e->reasons[0]->code)->toBe('revision_not_required');
    }
})->with([
    'Lulus Tanpa Perbaikan' => [AssessmentOutcome::PassedWithoutRevision],
    'Tidak Lulus Dengan Seminar Ulang' => [AssessmentOutcome::FailedRetake],
]);

it('menolak membuka daftar revisi ganda untuk keputusan yang sama (409)', function () {
    $service = new RevisionListService;
    $decision = new AssessmentDecision(1, 'BA-012', AssessmentOutcome::PassedWithRevision, 4, new DateTimeImmutable('2026-12-05T15:00:00+07:00'));

    $first = $service->openFromDecision(100, 1, $decision, []);

    try {
        $service->openFromDecision(100, 1, $decision, [], $first);
        $this->fail('Seharusnya melempar RuleViolationException.');
    } catch (RuleViolationException $e) {
        expect($e->reasons[0]->code)->toBe('revision_already_opened');
    }
});
