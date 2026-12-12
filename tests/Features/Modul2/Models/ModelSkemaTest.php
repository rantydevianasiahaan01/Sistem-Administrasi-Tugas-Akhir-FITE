<?php

declare(strict_types=1);

// Penjaga kesesuaian model Eloquent M08–M10 dengan skema PostgreSQL (schema/): kolom, wajib isi, relasi, dan cast.

use App\Modules\Modul2\Features\Assessment\Data\AssessmentOutcome;
use App\Modules\Modul2\Features\Assessment\Models\AssessmentResult;
use App\Modules\Modul2\Features\Assessment\Models\AttendanceSheet;
use App\Modules\Modul2\Features\Assessment\Models\FeedbackSheet;
use App\Modules\Modul2\Features\Assessment\Models\MinutesConfirmation;
use App\Modules\Modul2\Features\Assessment\Models\MinutesSubmission;
use App\Modules\Modul2\Features\Assessment\Models\OnlineSession;
use App\Modules\Modul2\Features\Assessment\Models\ScoreItem;
use App\Modules\Modul2\Features\Assessment\Models\ScoreSheet;
use App\Modules\Modul2\Features\Assessment\Models\ScoreUnlock;
use App\Modules\Modul2\Features\FinalGrades\Models\AdministrationScore;
use App\Modules\Modul2\Features\FinalGrades\Models\FinalGrade;
use App\Modules\Modul2\Features\FinalGrades\Models\GradeAppeal;
use App\Modules\Modul2\Features\Revisions\Data\RevisionStatus;
use App\Modules\Modul2\Features\Revisions\Models\Revision;
use App\Modules\Modul2\Features\Revisions\Models\RevisionApproval;
use App\Modules\Modul2\Features\Revisions\Models\RevisionNotification;
use App\Modules\Modul2\Features\Revisions\Models\RevisionResponse;
use App\Modules\Modul2\Features\Revisions\Models\RevisionSubmission;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

uses(TestCase::class);

const MODEL_M08_M10 = [
    AttendanceSheet::class, FeedbackSheet::class, MinutesSubmission::class, MinutesConfirmation::class,
    AssessmentResult::class, ScoreSheet::class, ScoreItem::class, ScoreUnlock::class, OnlineSession::class,
    Revision::class, RevisionSubmission::class, RevisionResponse::class, RevisionApproval::class, RevisionNotification::class,
    AdministrationScore::class, FinalGrade::class, GradeAppeal::class,
];

it('mengisi hanya kolom yang ada, dan semua kolom wajib bisa diisi', function (string $class): void {
    /** @var Model $model */
    $model = new $class;
    $columns = DB::select(
        'select column_name, is_nullable, column_default from information_schema.columns where table_schema = current_schema() and table_name = ?',
        [$model->getTable()],
    );

    expect($columns)->not->toBeEmpty("tabel {$model->getTable()} tidak ada di basis data uji");

    $names = array_map(static fn (object $c): string => $c->column_name, $columns);
    $required = array_map(
        static fn (object $c): string => $c->column_name,
        array_filter($columns, static fn (object $c): bool => $c->is_nullable === 'NO' && $c->column_default === null && $c->column_name !== 'id'),
    );

    expect(array_diff($model->getFillable(), $names))->toBe([])
        ->and(array_values(array_diff($required, $model->getFillable())))->toBe([])
        ->and($names)->toContain('created_at', 'updated_at');
})->with(MODEL_M08_M10);

it('mengikat relasi ke model yang benar', function (): void {
    $relations = [
        [Revision::class, 'submissions', RevisionSubmission::class],
        [Revision::class, 'notifications', RevisionNotification::class],
        [Revision::class, 'assessmentResult', AssessmentResult::class],
        [RevisionSubmission::class, 'responses', RevisionResponse::class],
        [RevisionSubmission::class, 'approvals', RevisionApproval::class],
        [RevisionResponse::class, 'feedbackSheet', FeedbackSheet::class],
        [FeedbackSheet::class, 'responses', RevisionResponse::class],
        [MinutesSubmission::class, 'confirmations', MinutesConfirmation::class],
        [AssessmentResult::class, 'revision', Revision::class],
        [ScoreSheet::class, 'items', ScoreItem::class],
        [ScoreSheet::class, 'unlocks', ScoreUnlock::class],
        [FinalGrade::class, 'appeals', GradeAppeal::class],
        [GradeAppeal::class, 'finalGrade', FinalGrade::class],
    ];

    foreach ($relations as [$owner, $name, $related]) {
        $relation = (new $owner)->{$name}();

        expect($relation)->toBeInstanceOf(Relation::class)
            ->and($relation->getRelated())->toBeInstanceOf($related);
    }
});

it('mengubah nilai kolom ke tipe yang dipakai logika F08–F10', function (): void {
    $revision = new Revision([
        'status' => 'returned', 'due_date' => '2026-12-09', 'decision_history' => [['action' => 'return_revision']],
    ]);
    $result = new AssessmentResult(['outcome' => 'passed_with_revision', 'decided_at' => '2026-12-06 09:00:00']);
    $sheet = new ScoreSheet(['total_score' => '85.5', 'status' => 'locked']);

    expect($revision->status)->toBe(RevisionStatus::Returned)
        ->and($revision->due_date->toDateString())->toBe('2026-12-09')
        ->and($revision->decision_history)->toBeArray()
        ->and($result->outcome)->toBe(AssessmentOutcome::PassedWithRevision)
        ->and($result->decided_at->format('H:i'))->toBe('09:00')
        ->and($sheet->total_score)->toBe('85.50');
});
