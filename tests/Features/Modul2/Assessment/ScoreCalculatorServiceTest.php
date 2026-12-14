<?php

declare(strict_types=1);

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Configuration\AssessorShare;
use App\Contracts\Modul1\Fakes\FakeConfigurationReader;
use App\Contracts\Modul1\Fakes\SampleData;
use App\Modules\Modul2\Features\Assessment\Data\RubricItemScore;
use App\Modules\Modul2\Features\Assessment\Services\ScoreCalculatorService;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

// ValidationException membutuhkan container Laravel (facade Validator).
uses(TestCase::class);

/**
 * @return list<RubricItemScore>
 */
function defenseRubricItems(float $a, float $b1, float $b2, float $c): array
{
    return [
        new RubricItemScore('A', 'Deliverables', 40.0, $a),
        new RubricItemScore('B1', 'Presentasi - Delivery', 5.0, $b1),
        new RubricItemScore('B2', 'Presentasi - Organization', 5.0, $b2),
        new RubricItemScore('C', 'Tanya jawab', 50.0, $c),
    ];
}

/**
 * @return list<AssessorShare>
 */
function s1ifDefenseShares(): array
{
    return [
        new AssessorShare('supervisor_1', 15.0),
        new AssessorShare('supervisor_2', 15.0),
        new AssessorShare('examiner_1', 35.0),
        new AssessorShare('examiner_2', 35.0),
    ];
}

it('menghitung nilai sidang (NS) dari 4 penilai S1IF tanpa pembulatan antara beserta rincian penelusuran', function () {
    $service = new ScoreCalculatorService;

    // PBB1 = 80*0.4 + 85*0.05 + 85*0.05 + 82*0.5 = 32 + 4.25 + 4.25 + 41 = 81.5
    // PBB2 = 78*0.4 + 80*0.05 + 80*0.05 + 80*0.5 = 31.2 + 4 + 4 + 40 = 79.2
    // PGJ1 = 75*0.4 + 70*0.05 + 80*0.05 + 76*0.5 = 30 + 3.5 + 4 + 38 = 75.5
    // PGJ2 = 85*0.4 + 90*0.05 + 80*0.05 + 84*0.5 = 34 + 4.5 + 4 + 42 = 84.5
    // NS = 81.5*0.15 (12.225) + 79.2*0.15 (11.88) + 75.5*0.35 (26.425) + 84.5*0.35 (29.575) = 80.105
    $recap = $service->calculateComponent(
        studentId: SampleData::M1,
        componentName: 'Nilai Sidang (NS)',
        shares: s1ifDefenseShares(),
        submittedItemsByRole: [
            'supervisor_1' => defenseRubricItems(80, 85, 85, 82),
            'supervisor_2' => defenseRubricItems(78, 80, 80, 80),
            'examiner_1' => defenseRubricItems(75, 70, 80, 76),
            'examiner_2' => defenseRubricItems(85, 90, 80, 84),
        ],
        assessorIdsByRole: [
            'supervisor_1' => SampleData::D1,
            'supervisor_2' => SampleData::D2,
            'examiner_1' => 103,
            'examiner_2' => 104,
        ],
    );

    expect($recap->isComplete)->toBeTrue()
        ->and($recap->pendingAssessorRoles)->toBe([])
        ->and($recap->displayStatus())->toBe('Lengkap')
        ->and($recap->totalScore)->toEqualWithDelta(80.105, 0.000001)
        ->and($recap->assessors)->toHaveCount(4)
        ->and($recap->assessors[0]->assessorId)->toBe(SampleData::D1)
        ->and($recap->assessors[0]->sheetScore)->toEqualWithDelta(81.5, 0.000001)
        ->and($recap->assessors[0]->weightedContribution)->toEqualWithDelta(12.225, 0.000001)
        ->and($recap->assessors[0]->items)->toHaveCount(4)
        ->and($recap->assessors[0]->items[0]->weightedScore)->toBe(32.0);
});

it('menghitung nilai bimbingan (NB) dari Pembimbing 1 dan Pembimbing 2 (50% / 50%)', function () {
    $service = new ScoreCalculatorService;

    $nbItems1 = [
        new RubricItemScore('A', 'Personality', 20.0, 90.0),
        new RubricItemScore('B1', 'Interaksi', 20.0, 85.0),
        new RubricItemScore('B2', 'Proses bimbingan', 30.0, 80.0),
        new RubricItemScore('C1', 'Penguasaan materi', 20.0, 85.0),
        new RubricItemScore('C2', 'Skill penunjang', 10.0, 80.0),
    ]; // 18 + 17 + 24 + 17 + 8 = 84.0

    $nbItems2 = [
        new RubricItemScore('A', 'Personality', 20.0, 80.0),
        new RubricItemScore('B1', 'Interaksi', 20.0, 80.0),
        new RubricItemScore('B2', 'Proses bimbingan', 30.0, 80.0),
        new RubricItemScore('C1', 'Penguasaan materi', 20.0, 80.0),
        new RubricItemScore('C2', 'Skill penunjang', 10.0, 80.0),
    ]; // 80.0

    $recap = $service->calculateComponent(
        studentId: SampleData::M1,
        componentName: 'Nilai Bimbingan (NB)',
        shares: [
            new AssessorShare('supervisor_1', 50.0),
            new AssessorShare('supervisor_2', 50.0),
        ],
        submittedItemsByRole: [
            'supervisor_1' => $nbItems1,
            'supervisor_2' => $nbItems2,
        ],
    );

    expect($recap->isComplete)->toBeTrue()
        ->and($recap->totalScore)->toBe(82.0);
});

it('menampilkan belum dinilai (bukan 0) bila ada penilai yang belum mengirim', function () {
    $recap = (new ScoreCalculatorService)->calculateComponent(
        studentId: SampleData::M1,
        componentName: 'Nilai Sidang (NS)',
        shares: s1ifDefenseShares(),
        submittedItemsByRole: [
            'supervisor_1' => defenseRubricItems(80, 80, 80, 80),
            'examiner_1' => defenseRubricItems(85, 85, 85, 85),
        ],
    );

    expect($recap->isComplete)->toBeFalse()
        ->and($recap->totalScore)->toBeNull()
        ->and($recap->displayStatus())->toBe('Belum dinilai')
        ->and($recap->pendingAssessorRoles)->toBe(['supervisor_2', 'examiner_2'])
        ->and($recap->assessors[1]->isSubmitted)->toBeFalse()
        ->and($recap->assessors[1]->sheetScore)->toBeNull()
        ->and($recap->assessors[1]->weightedContribution)->toBeNull()
        ->and($recap->assessors[1]->displayStatus())->toBe('Belum dinilai');
});

it('membaca porsi penilai langsung dari AssessmentComponent snapshot Modul 1', function () {
    $snapshot = (new FakeConfigurationReader)->snapshotForGroup(1);
    $stage = $snapshot->stage(SampleData::STAGE_SIDANG);
    $examinerComponent = $stage->components[1]; // Nilai Penguji: examiner_1 50%, examiner_2 50%

    $recap = (new ScoreCalculatorService)->calculateComponentFromConfig(
        studentId: SampleData::M1,
        component: $examinerComponent,
        submittedItemsByRole: [
            'examiner_1' => [
                new RubricItemScore('P', 'Presentasi', 40.0, 80.0),
                new RubricItemScore('M', 'Penguasaan materi', 60.0, 90.0),
            ], // 32 + 54 = 86
            'examiner_2' => [
                new RubricItemScore('P', 'Presentasi', 40.0, 70.0),
                new RubricItemScore('M', 'Penguasaan materi', 60.0, 80.0),
            ], // 28 + 48 = 76
        ],
    );

    expect($recap->componentName)->toBe('Nilai Penguji')
        ->and($recap->isComplete)->toBeTrue()
        ->and($recap->totalScore)->toBe(81.0);
});

it('menghitung nilai sementara kegiatan dari NS dan NB tanpa pembulatan antara', function () {
    $service = new ScoreCalculatorService;

    // (40 * 80 + 45 * 85) / 85 = (3200 + 3825) / 85 = 7025 / 85
    $complete = $service->calculateProvisionalScore(
        studentId: SampleData::M1,
        componentWeights: ['defense' => 40.0, 'supervision' => 45.0],
        componentScores: ['defense' => 80.0, 'supervision' => 85.0],
    );

    expect($complete->isComplete)->toBeTrue()
        ->and($complete->missingComponents)->toBe([])
        ->and($complete->score)->toEqualWithDelta(7025 / 85, 0.000001);

    $incomplete = $service->calculateProvisionalScore(
        studentId: SampleData::M1,
        componentWeights: ['defense' => 40.0, 'supervision' => 45.0],
        componentScores: ['defense' => 80.0, 'supervision' => null],
    );

    expect($incomplete->isComplete)->toBeFalse()
        ->and($incomplete->missingComponents)->toBe(['supervision'])
        ->and($incomplete->score)->toBeNull();
});

it('menghitung nilai satu lembar rubrik lewat calculateSheetScore', function () {
    $score = (new ScoreCalculatorService)->calculateSheetScore(defenseRubricItems(80, 90, 70, 85));

    // 32 + 4.5 + 3.5 + 42.5 = 82.5
    expect($score)->toBe(82.5);
});

it('menolak nilai butir atau komponen sementara di luar rentang 0–100 (422)', function (float $invalidScore) {
    (new ScoreCalculatorService)->calculateSheetScore([
        new RubricItemScore('A', 'Deliverables', 100.0, $invalidScore),
    ]);
})->with([-0.1, 100.1, NAN, INF])->throws(ValidationException::class);

it('menolak porsi penilai atau bobot rubrik yang tidak valid (409)', function (callable $action, string $expectedCode) {
    try {
        $action(new ScoreCalculatorService);
        $this->fail('Seharusnya melempar RuleViolationException.');
    } catch (RuleViolationException $e) {
        expect($e->httpStatus())->toBe(409)
            ->and($e->reasons[0]->code)->toBe($expectedCode);
    }
})->with([
    'porsi penilai kosong' => [
        fn (ScoreCalculatorService $s) => $s->calculateComponent(1, 'NS', [], []),
        'empty_assessor_shares',
    ],
    'porsi penilai duplikat' => [
        fn (ScoreCalculatorService $s) => $s->calculateComponent(1, 'NS', [
            new AssessorShare('examiner_1', 50.0),
            new AssessorShare('examiner_1', 50.0),
        ], []),
        'duplicate_assessor_share',
    ],
    'total porsi penilai bukan 100%' => [
        fn (ScoreCalculatorService $s) => $s->calculateComponent(1, 'NS', [
            new AssessorShare('examiner_1', 40.0),
            new AssessorShare('examiner_2', 40.0),
        ], []),
        'invalid_total_assessor_share',
    ],
    'daftar butir rubrik kosong' => [
        fn (ScoreCalculatorService $s) => $s->calculateSheetScore([]),
        'empty_rubric_items',
    ],
    'kode butir rubrik duplikat' => [
        fn (ScoreCalculatorService $s) => $s->calculateSheetScore([
            new RubricItemScore('A', 'A1', 50.0, 80.0),
            new RubricItemScore('A', 'A2', 50.0, 80.0),
        ]),
        'duplicate_rubric_item',
    ],
    'total bobot butir bukan 100%' => [
        fn (ScoreCalculatorService $s) => $s->calculateSheetScore([
            new RubricItemScore('A', 'Deliverables', 40.0, 80.0),
            new RubricItemScore('C', 'Tanya jawab', 50.0, 80.0),
        ]),
        'invalid_rubric_total_weight',
    ],
    'bobot nilai sementara kosong' => [
        fn (ScoreCalculatorService $s) => $s->calculateProvisionalScore(1, [], []),
        'empty_provisional_weights',
    ],
    'bobot nilai sementara <= 0' => [
        fn (ScoreCalculatorService $s) => $s->calculateProvisionalScore(1, ['defense' => 0.0], ['defense' => 80.0]),
        'invalid_provisional_weight',
    ],
]);
