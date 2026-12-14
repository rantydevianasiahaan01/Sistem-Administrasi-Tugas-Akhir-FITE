<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\FinalGrades\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Configuration\GradeBand;
use App\Contracts\Modul1\Configuration\GroupConfigSnapshot;
use App\Modules\Modul2\Features\FinalGrades\Data\FinalGradeComponentBreakdown;
use App\Modules\Modul2\Features\FinalGrades\Data\FinalGradeComponentInput;
use App\Modules\Modul2\Features\FinalGrades\Data\PhaseCode;
use App\Modules\Modul2\Features\FinalGrades\Data\StudentPhaseGradeRecap;
use Illuminate\Validation\ValidationException;

/**
 * F10.2: rekap nilai akhir per mahasiswa/kelompok untuk fase TA-I dan TA-II.
 *
 * - Bobot komponen dibaca dari konfigurasi prodi (contoh S1IF: 40% NS + 45% NB + 15% NAD), tanpa pembulatan antara (AC-F10.2-01).
 * - Rincian asal angka per komponen disertakan untuk penelusuran Koordinator (AC-F10.2-03).
 * - Komponen yang belum tersedia ditandai pada rekap dan menghasilkan status Belum dinilai (AC-F10.2-04).
 */
final class FinalGradeCalculator
{
    private const WEIGHT_TOLERANCE = 0.0001;

    public function __construct(
        private readonly GradeConverterService $gradeConverter = new GradeConverterService,
    ) {}

    /**
     * Hitung rekap nilai akhir satu mahasiswa untuk satu fase dari daftar komponen berbobot.
     *
     * @param  list<FinalGradeComponentInput>  $components
     * @param  list<GradeBand>  $gradeScale
     *
     * @throws ValidationException 422 bila ada skor komponen di luar rentang 0–100
     * @throws RuleViolationException 409 bila daftar komponen atau total bobot (harus 100%) tidak valid
     */
    public function calculatePhase(
        int $studentId,
        PhaseCode $phase,
        array $components,
        array $gradeScale,
    ): StudentPhaseGradeRecap {
        $this->validateComponents($components);

        $breakdowns = [];
        $missing = [];
        $total = 0.0;

        foreach ($components as $component) {
            if ($component->score === null) {
                $missing[] = $component->code;
                $breakdowns[] = new FinalGradeComponentBreakdown(
                    code: $component->code,
                    name: $component->name,
                    weightPercent: $component->weightPercent,
                    score: null,
                    weightedScore: null,
                    isAvailable: false,
                    sourceStage: $component->sourceStage,
                );

                continue;
            }

            if (is_nan($component->score) || is_infinite($component->score) || $component->score < 0.0 || $component->score > 100.0) {
                throw ValidationException::withMessages([
                    "scores.{$component->code}" => "Nilai komponen {$component->name} harus berada di antara 0 sampai 100.",
                ]);
            }

            $weighted = $component->score * ($component->weightPercent / 100.0);
            $total += $weighted;

            $breakdowns[] = new FinalGradeComponentBreakdown(
                code: $component->code,
                name: $component->name,
                weightPercent: $component->weightPercent,
                score: $component->score,
                weightedScore: $weighted,
                isAvailable: true,
                sourceStage: $component->sourceStage,
            );
        }

        $isComplete = $missing === [];
        $finalScore = $isComplete ? $total : null;
        $grade = $this->gradeConverter->convert($finalScore, $gradeScale);

        return new StudentPhaseGradeRecap(
            studentId: $studentId,
            phase: $phase,
            components: $breakdowns,
            missingComponents: $missing,
            isComplete: $isComplete,
            finalScore: $finalScore,
            grade: $grade,
        );
    }

    /**
     * Hitung rekap nilai akhir satu mahasiswa untuk satu fase menggunakan snapshot konfigurasi Modul 1.
     *
     * @param  array<int, float|null>  $scoresByComponentId  peta assessment_component_id => nilai (0–100 atau null)
     *
     * @throws ValidationException 422 bila ada skor komponen di luar rentang 0–100
     * @throws RuleViolationException 409 bila komponen fase di snapshot kosong atau bobot tidak valid
     */
    public function calculatePhaseFromSnapshot(
        int $studentId,
        PhaseCode $phase,
        array $scoresByComponentId,
        GroupConfigSnapshot $snapshot,
    ): StudentPhaseGradeRecap {
        $inputs = [];

        foreach ($snapshot->stages as $stage) {
            if ($stage->phase !== $phase->value) {
                continue;
            }

            foreach ($stage->components as $component) {
                if ($component->parentId !== null) {
                    continue;
                }

                $inputs[] = new FinalGradeComponentInput(
                    code: (string) $component->id,
                    name: $component->name,
                    weightPercent: $component->weightPercent,
                    score: $scoresByComponentId[$component->id] ?? null,
                    sourceStage: $stage->name,
                );
            }
        }

        return $this->calculatePhase($studentId, $phase, $inputs, $snapshot->gradeScale);
    }

    /**
     * Hitung rekap nilai akhir untuk seluruh anggota kelompok pada satu fase.
     *
     * @param  array<int, list<FinalGradeComponentInput>>  $componentsByStudent  dikunci student_id
     * @param  list<GradeBand>  $gradeScale
     * @return array<int, StudentPhaseGradeRecap> dikunci student_id
     */
    public function calculateGroupPhase(
        PhaseCode $phase,
        array $componentsByStudent,
        array $gradeScale,
    ): array {
        $recaps = [];

        foreach ($componentsByStudent as $studentId => $components) {
            $recaps[$studentId] = $this->calculatePhase($studentId, $phase, $components, $gradeScale);
        }

        return $recaps;
    }

    /**
     * @param  list<FinalGradeComponentInput>  $components
     *
     * @throws RuleViolationException 409 bila daftar komponen atau total bobot tidak valid
     */
    private function validateComponents(array $components): void
    {
        if ($components === []) {
            throw RuleViolationException::because([
                new Reason('empty_grade_components', 'Daftar komponen nilai akhir tidak boleh kosong.'),
            ]);
        }

        $seenCodes = [];
        $totalWeight = 0.0;

        foreach ($components as $component) {
            if (isset($seenCodes[$component->code])) {
                throw RuleViolationException::because([
                    new Reason('duplicate_grade_component', "Komponen nilai {$component->code} terduplikasi."),
                ]);
            }
            $seenCodes[$component->code] = true;

            if ($component->weightPercent <= 0.0 || $component->weightPercent > 100.0) {
                throw RuleViolationException::because([
                    new Reason('invalid_component_weight', "Bobot komponen {$component->name} harus lebih dari 0 dan maksimal 100."),
                ]);
            }

            $totalWeight += $component->weightPercent;
        }

        if (abs($totalWeight - 100.0) > self::WEIGHT_TOLERANCE) {
            throw RuleViolationException::because([
                new Reason('invalid_total_weight', "Total bobot komponen nilai akhir harus 100%, saat ini {$totalWeight}%."),
            ]);
        }
    }
}
