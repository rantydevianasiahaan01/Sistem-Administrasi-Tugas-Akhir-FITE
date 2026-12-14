<?php

declare(strict_types=1);

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Configuration\GradeBand;
use App\Contracts\Modul1\Fakes\FakeConfigurationReader;
use App\Modules\Modul2\Features\FinalGrades\Data\FinalGradeComponentInput;
use App\Modules\Modul2\Features\FinalGrades\Data\GradeConversionStatus;
use App\Modules\Modul2\Features\FinalGrades\Data\PhaseCode;
use App\Modules\Modul2\Features\FinalGrades\Services\FinalGradeCalculator;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

// ValidationException membutuhkan container Laravel (facade Validator).
uses(TestCase::class);

/**
 * @return list<GradeBand>
 */
function s1ifRecapScale(): array
{
    return [
        new GradeBand('A', 4.0, 79.5, 100.0, false, false),
        new GradeBand('AB', 3.5, 72.0, 79.49, false, false),
        new GradeBand('B', 3.0, 64.5, 71.99, false, false),
        new GradeBand('BC', 2.5, 57.0, 64.49, true, false),
        new GradeBand('C', 2.0, 49.5, 56.99, false, true),
        new GradeBand('D', 1.0, 34.0, 49.49, false, false),
        new GradeBand('E', 0.0, 0.0, 33.99, false, false),
    ];
}

it('menghitung nilai akhir S1IF (0.40 NS + 0.45 NB + 0.15 NAD) tanpa pembulatan antara beserta rincian asal', function () {
    $recap = (new FinalGradeCalculator)->calculatePhase(
        studentId: 1,
        phase: PhaseCode::Ta1,
        components: [
            new FinalGradeComponentInput('defense', 'Nilai Sidang (NS)', 40.0, 78.75, 'Sidang TA-I'),
            new FinalGradeComponentInput('supervision', 'Nilai Bimbingan (NB)', 45.0, 82.5, 'Sidang TA-I'),
            new FinalGradeComponentInput('administration', 'Nilai Administrasi (NAD)', 15.0, 70.0, 'Administrasi TA-I'),
        ],
        gradeScale: s1ifRecapScale(),
    );

    // 0.40*78.75 (31.5) + 0.45*82.5 (37.125) + 0.15*70 (10.5) = 79.125 -> ceil 80 -> A
    expect($recap->studentId)->toBe(1)
        ->and($recap->phase)->toBe(PhaseCode::Ta1)
        ->and($recap->isComplete)->toBeTrue()
        ->and($recap->missingComponents)->toBe([])
        ->and($recap->finalScore)->toBe(79.125)
        ->and($recap->grade->displayScore)->toBe(80)
        ->and($recap->grade->letter)->toBe('A')
        ->and($recap->grade->isPassed)->toBeTrue()
        ->and($recap->components)->toHaveCount(3)
        ->and($recap->components[1]->weightedScore)->toBe(37.125)
        ->and($recap->components[1]->sourceStage)->toBe('Sidang TA-I')
        ->and($recap->components[1]->isAvailable)->toBeTrue();
});

it('menandai komponen yang belum tersedia dan menghasilkan status belum dinilai', function () {
    $recap = (new FinalGradeCalculator)->calculatePhase(
        studentId: 2,
        phase: PhaseCode::Ta2,
        components: [
            new FinalGradeComponentInput('defense', 'Nilai Sidang (NS)', 40.0, 80.0, 'Sidang TA-II'),
            new FinalGradeComponentInput('supervision', 'Nilai Bimbingan (NB)', 45.0, 85.0, 'Sidang TA-II'),
            new FinalGradeComponentInput('administration', 'Nilai Administrasi (NAD)', 15.0, null, 'Administrasi TA-II'),
        ],
        gradeScale: s1ifRecapScale(),
    );

    expect($recap->isComplete)->toBeFalse()
        ->and($recap->missingComponents)->toBe(['administration'])
        ->and($recap->finalScore)->toBeNull()
        ->and($recap->grade->status)->toBe(GradeConversionStatus::Unassessed)
        ->and($recap->grade->displayLabel())->toBe('Belum dinilai')
        ->and($recap->components[2]->isAvailable)->toBeFalse()
        ->and($recap->components[2]->weightedScore)->toBeNull();
});

it('menghitung rekap fase dari snapshot konfigurasi Modul 1 (FakeConfigurationReader)', function () {
    $snapshot = (new FakeConfigurationReader)->snapshotForGroup(1);
    $calculator = new FinalGradeCalculator;

    // Di FakeConfigurationReader, stage Sidang TA-II (ta_2) punya komponen id 3 (40%) dan id 4 (60%).
    $complete = $calculator->calculatePhaseFromSnapshot(
        studentId: 1,
        phase: PhaseCode::Ta2,
        scoresByComponentId: [3 => 85.0, 4 => 75.0],
        snapshot: $snapshot,
    );

    // 0.40*85 + 0.60*75 = 34 + 45 = 79.0 -> AB di FakeConfigurationReader
    expect($complete->isComplete)->toBeTrue()
        ->and($complete->finalScore)->toBe(79.0)
        ->and($complete->grade->letter)->toBe('AB')
        ->and($complete->grade->isPassed)->toBeTrue()
        ->and($complete->components[0]->sourceStage)->toBe('Sidang TA-II');

    $incomplete = $calculator->calculatePhaseFromSnapshot(
        studentId: 1,
        phase: PhaseCode::Ta2,
        scoresByComponentId: [3 => 85.0],
        snapshot: $snapshot,
    );

    expect($incomplete->isComplete)->toBeFalse()
        ->and($incomplete->missingComponents)->toBe(['4'])
        ->and($incomplete->finalScore)->toBeNull();
});

it('merekap nilai akhir per kelompok untuk beberapa mahasiswa sekaligus', function () {
    $recaps = (new FinalGradeCalculator)->calculateGroupPhase(
        phase: PhaseCode::Ta1,
        componentsByStudent: [
            1 => [
                new FinalGradeComponentInput('defense', 'NS', 40.0, 60.0),
                new FinalGradeComponentInput('supervision', 'NB', 45.0, 60.0),
                new FinalGradeComponentInput('administration', 'NAD', 15.0, 60.0),
            ],
            2 => [
                new FinalGradeComponentInput('defense', 'NS', 40.0, 50.0),
                new FinalGradeComponentInput('supervision', 'NB', 45.0, null),
                new FinalGradeComponentInput('administration', 'NAD', 15.0, 70.0),
            ],
        ],
        gradeScale: s1ifRecapScale(),
    );

    expect(array_keys($recaps))->toBe([1, 2])
        ->and($recaps[1]->isComplete)->toBeTrue()
        ->and($recaps[1]->grade->letter)->toBe('BC')
        ->and($recaps[1]->grade->isPassed)->toBeTrue()
        ->and($recaps[2]->isComplete)->toBeFalse()
        ->and($recaps[2]->missingComponents)->toBe(['supervision']);
});

it('menolak skor komponen di luar rentang 0–100 (422)', function (float $invalidScore) {
    (new FinalGradeCalculator)->calculatePhase(
        studentId: 1,
        phase: PhaseCode::Ta1,
        components: [
            new FinalGradeComponentInput('defense', 'NS', 100.0, $invalidScore),
        ],
        gradeScale: s1ifRecapScale(),
    );
})->with([-1.0, 100.5, NAN, INF])->throws(ValidationException::class);

it('menolak daftar komponen kosong (409)', function () {
    try {
        (new FinalGradeCalculator)->calculatePhase(1, PhaseCode::Ta1, [], s1ifRecapScale());
        $this->fail('Seharusnya melempar RuleViolationException.');
    } catch (RuleViolationException $e) {
        expect($e->httpStatus())->toBe(409)
            ->and($e->reasons[0]->code)->toBe('empty_grade_components');
    }
});

it('menolak kode komponen yang terduplikasi (409)', function () {
    try {
        (new FinalGradeCalculator)->calculatePhase(
            1,
            PhaseCode::Ta1,
            [
                new FinalGradeComponentInput('defense', 'NS 1', 50.0, 80.0),
                new FinalGradeComponentInput('defense', 'NS 2', 50.0, 80.0),
            ],
            s1ifRecapScale(),
        );
        $this->fail('Seharusnya melempar RuleViolationException.');
    } catch (RuleViolationException $e) {
        expect($e->httpStatus())->toBe(409)
            ->and($e->reasons[0]->code)->toBe('duplicate_grade_component');
    }
});

it('menolak bobot komponen tidak valid atau total bobot tidak 100% (409)', function (array $components, string $expectedCode) {
    try {
        (new FinalGradeCalculator)->calculatePhase(1, PhaseCode::Ta1, $components, s1ifRecapScale());
        $this->fail('Seharusnya melempar RuleViolationException.');
    } catch (RuleViolationException $e) {
        expect($e->httpStatus())->toBe(409)
            ->and($e->reasons[0]->code)->toBe($expectedCode);
    }
})->with([
    'bobot nol' => [
        [
            new FinalGradeComponentInput('defense', 'NS', 0.0, 80.0),
            new FinalGradeComponentInput('supervision', 'NB', 100.0, 80.0),
        ],
        'invalid_component_weight',
    ],
    'total kurang dari 100%' => [
        [
            new FinalGradeComponentInput('defense', 'NS', 40.0, 80.0),
            new FinalGradeComponentInput('supervision', 'NB', 45.0, 80.0),
        ],
        'invalid_total_weight',
    ],
    'total lebih dari 100%' => [
        [
            new FinalGradeComponentInput('defense', 'NS', 50.0, 80.0),
            new FinalGradeComponentInput('supervision', 'NB', 60.0, 80.0),
        ],
        'invalid_total_weight',
    ],
]);
