<?php

declare(strict_types=1);

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Configuration\GradeBand;
use App\Contracts\Modul1\Fakes\FakeConfigurationReader;
use App\Modules\Modul2\Features\FinalGrades\Data\GradeConversionStatus;
use App\Modules\Modul2\Features\FinalGrades\Services\GradeConverterService;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

// ValidationException membutuhkan container Laravel (facade Validator).
uses(TestCase::class);

/**
 * Skala nilai S1IF sesuai PRD AC-F10.3-01 & AC-F10.3-03 (batas lulus BC = 57).
 *
 * @return list<GradeBand>
 */
function s1ifGradeScale(): array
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

it('mengonversi nilai ke huruf dan klasifikasi lulus sesuai skala S1IF', function (
    float $rawScore,
    int $expectedDisplay,
    string $expectedLetter,
    float $expectedPoint,
    bool $expectedPassed,
) {
    $result = (new GradeConverterService)->convert($rawScore, s1ifGradeScale());

    expect($result->isAssessed())->toBeTrue()
        ->and($result->status)->toBe(GradeConversionStatus::Assessed)
        ->and($result->rawScore)->toBe($rawScore)
        ->and($result->displayScore)->toBe($expectedDisplay)
        ->and($result->letter)->toBe($expectedLetter)
        ->and($result->displayLabel())->toBe($expectedLetter)
        ->and($result->gradePoint)->toBe($expectedPoint)
        ->and($result->isPassed)->toBe($expectedPassed);
})->with([
    'nilai sempurna' => [100.0, 100, 'A', 4.0, true],
    'pembulatan ke atas masuk A (79.1 -> 80)' => [79.1, 80, 'A', 4.0, true],
    'batas bawah AB' => [72.0, 72, 'AB', 3.5, true],
    'rentang B' => [64.6, 65, 'B', 3.0, true],
    'pembulatan ke atas masuk batas lulus BC (56.01 -> 57)' => [56.01, 57, 'BC', 2.5, true],
    'tepat di bawah batas lulus (56.0 -> C)' => [56.0, 56, 'C', 2.0, false],
    'rentang D' => [34.0, 34, 'D', 1.0, false],
    'rentang E' => [0.0, 0, 'E', 0.0, false],
]);

it('menjaga presisi floating-point agar nilai bulat tidak naik saat dibulatkan ke atas', function () {
    $score = 0.40 * 80 + 0.45 * 80 + 0.15 * 80;
    $service = new GradeConverterService;

    expect($service->displayScore($score))->toBe(80);
});

it('menampilkan belum dinilai (bukan E) bila nilai masih null', function () {
    $result = (new GradeConverterService)->convert(null, s1ifGradeScale());

    expect($result->isAssessed())->toBeFalse()
        ->and($result->status)->toBe(GradeConversionStatus::Unassessed)
        ->and($result->rawScore)->toBeNull()
        ->and($result->displayScore)->toBeNull()
        ->and($result->letter)->toBeNull()
        ->and($result->gradePoint)->toBeNull()
        ->and($result->isPassed)->toBeNull()
        ->and($result->displayLabel())->toBe('Belum dinilai');
});

it('membaca skala dan batas lulus secara dinamis dari snapshot konfigurasi Modul 1', function () {
    $snapshot = (new FakeConfigurationReader)->snapshotForGroup(1);
    $service = new GradeConverterService;

    // Di FakeConfigurationReader, batas lulus (isMinPass) adalah BC (66.0); C (56.0) tidak lulus tetapi masih di jendela Tambahan.
    $passingBc = $service->convertFromSnapshot(66.0, $snapshot);
    $failingC = $service->convertFromSnapshot(56.0, $snapshot);

    expect($passingBc->letter)->toBe('BC')
        ->and($passingBc->isPassed)->toBeTrue()
        ->and($failingC->letter)->toBe('C')
        ->and($failingC->isPassed)->toBeFalse()
        ->and($failingC->isExtraWindowEligible)->toBeTrue();
});

it('menolak nilai di luar rentang 0–100 (422)', function (float $invalidScore) {
    (new GradeConverterService)->convert($invalidScore, s1ifGradeScale());
})->with([-0.01, -10.0, 100.01, 150.0, NAN, INF])->throws(ValidationException::class, 'Nilai harus berada di antara 0 sampai 100.');

it('menolak skala nilai kosong (409)', function () {
    try {
        (new GradeConverterService)->convert(80.0, []);
        $this->fail('Seharusnya melempar RuleViolationException.');
    } catch (RuleViolationException $e) {
        expect($e->httpStatus())->toBe(409)
            ->and($e->reasons[0]->code)->toBe('empty_grade_scale');
    }
});

it('menolak rentang skala nilai yang tumpang tindih (409)', function () {
    $overlapping = [
        new GradeBand('A', 4.0, 75.0, 100.0, false, false),
        new GradeBand('B', 3.0, 50.0, 75.0, true, false),
        new GradeBand('E', 0.0, 0.0, 49.99, false, false),
    ];

    try {
        (new GradeConverterService)->validateScale($overlapping);
        $this->fail('Seharusnya melempar RuleViolationException.');
    } catch (RuleViolationException $e) {
        expect($e->httpStatus())->toBe(409)
            ->and($e->reasons[0]->code)->toBe('overlapping_grade_scale');
    }
});

it('menolak rentang skala dengan batas tidak valid (409)', function () {
    $invalid = [
        new GradeBand('A', 4.0, 90.0, 80.0, true, false),
    ];

    try {
        (new GradeConverterService)->validateScale($invalid);
        $this->fail('Seharusnya melempar RuleViolationException.');
    } catch (RuleViolationException $e) {
        expect($e->httpStatus())->toBe(409)
            ->and($e->reasons[0]->code)->toBe('invalid_grade_band');
    }
});

it('menolak skala tanpa atau dengan lebih dari satu batas lulus (409)', function (array $scale) {
    try {
        (new GradeConverterService)->validateScale($scale);
        $this->fail('Seharusnya melempar RuleViolationException.');
    } catch (RuleViolationException $e) {
        expect($e->httpStatus())->toBe(409)
            ->and($e->reasons[0]->code)->toBe('invalid_min_pass_band');
    }
})->with([
    'tanpa batas lulus' => [[
        new GradeBand('A', 4.0, 70.0, 100.0, false, false),
        new GradeBand('E', 0.0, 0.0, 69.99, false, false),
    ]],
    'lebih dari satu batas lulus' => [[
        new GradeBand('A', 4.0, 70.0, 100.0, true, false),
        new GradeBand('C', 2.0, 50.0, 69.99, true, false),
    ]],
]);

it('menolak nilai yang jatuh di celah antar rentang skala (409)', function () {
    $gapped = [
        new GradeBand('A', 4.0, 80.0, 100.0, true, false),
        new GradeBand('E', 0.0, 0.0, 60.0, false, false),
    ];

    try {
        (new GradeConverterService)->convert(70.0, $gapped);
        $this->fail('Seharusnya melempar RuleViolationException.');
    } catch (RuleViolationException $e) {
        expect($e->httpStatus())->toBe(409)
            ->and($e->reasons[0]->code)->toBe('grade_band_not_found');
    }
});
