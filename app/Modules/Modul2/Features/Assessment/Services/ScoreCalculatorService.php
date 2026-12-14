<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Configuration\AssessmentComponent;
use App\Contracts\Modul1\Configuration\AssessorShare;
use App\Modules\Modul2\Features\Assessment\Data\AssessorScoreSheetResult;
use App\Modules\Modul2\Features\Assessment\Data\ComponentScoreRecap;
use App\Modules\Modul2\Features\Assessment\Data\ProvisionalStageScore;
use App\Modules\Modul2\Features\Assessment\Data\RubricItemBreakdown;
use App\Modules\Modul2\Features\Assessment\Data\RubricItemScore;
use Illuminate\Validation\ValidationException;

/**
 * F08.5: hitung nilai otomatis dari butir rubrik dan porsi penilai sesuai konfigurasi prodi.
 *
 * - Nilai lembar penilai = Σ(nilai butir × bobot butir / 100) tanpa pembulatan antara (AC-F08.5-01, AC-F08.5-02).
 * - Nilai komponen = Σ(nilai penilai × porsi penilai / 100) bila seluruh penilai telah mengirim.
 * - Penilai yang belum mengirim tidak dihitung sebagai 0, melainkan ditandai "Belum dinilai" (AC-F08.5-03).
 * - Rincian per butir dan per penilai disimpan untuk penelusuran Koordinator & penilai (AC-F08.5-04).
 */
final class ScoreCalculatorService
{
    private const WEIGHT_TOLERANCE = 0.0001;

    /**
     * Hitung nilai berbobot satu lembar rubrik (0–100) tanpa pembulatan antara.
     *
     * @param  list<RubricItemScore>  $items
     *
     * @throws ValidationException 422 bila ada nilai butir di luar rentang 0–100
     * @throws RuleViolationException 409 bila daftar butir kosong, duplikat, atau total bobot bukan 100%
     */
    public function calculateSheetScore(array $items): float
    {
        $breakdowns = $this->evaluateRubricItems($items);

        $total = 0.0;
        foreach ($breakdowns as $breakdown) {
            $total += $breakdown->weightedScore;
        }

        return $total;
    }

    /**
     * Hitung rekap otomatis satu komponen (mis. NS atau NB) memakai konfigurasi AssessmentComponent Modul 1.
     *
     * @param  array<string, list<RubricItemScore>|null>  $submittedItemsByRole  dikunci assessorRole
     * @param  array<string, int>  $assessorIdsByRole  dikunci assessorRole (opsional)
     */
    public function calculateComponentFromConfig(
        int $studentId,
        AssessmentComponent $component,
        array $submittedItemsByRole,
        array $assessorIdsByRole = [],
    ): ComponentScoreRecap {
        return $this->calculateComponent(
            studentId: $studentId,
            componentName: $component->name,
            shares: $component->shares,
            submittedItemsByRole: $submittedItemsByRole,
            assessorIdsByRole: $assessorIdsByRole,
        );
    }

    /**
     * Hitung rekap otomatis satu komponen dari daftar AssessorShare dan kiriman lembar per peran penilai.
     *
     * @param  list<AssessorShare>  $shares
     * @param  array<string, list<RubricItemScore>|null>  $submittedItemsByRole  dikunci assessorRole
     * @param  array<string, int>  $assessorIdsByRole  dikunci assessorRole (opsional)
     *
     * @throws ValidationException 422 bila ada nilai butir di luar rentang 0–100
     * @throws RuleViolationException 409 bila porsi penilai atau bobot butir tidak valid
     */
    public function calculateComponent(
        int $studentId,
        string $componentName,
        array $shares,
        array $submittedItemsByRole,
        array $assessorIdsByRole = [],
    ): ComponentScoreRecap {
        $this->validateShares($shares);

        $assessorResults = [];
        $pendingRoles = [];
        $totalScore = 0.0;

        foreach ($shares as $share) {
            $role = $share->assessorRole;
            $assessorId = $assessorIdsByRole[$role] ?? null;
            $items = $submittedItemsByRole[$role] ?? null;

            if ($items === null) {
                $pendingRoles[] = $role;
                $assessorResults[] = new AssessorScoreSheetResult(
                    assessorRole: $role,
                    assessorId: $assessorId,
                    sharePercent: $share->percent,
                    isSubmitted: false,
                    sheetScore: null,
                    weightedContribution: null,
                    items: [],
                );

                continue;
            }

            $breakdowns = $this->evaluateRubricItems($items);
            $sheetScore = 0.0;
            foreach ($breakdowns as $breakdown) {
                $sheetScore += $breakdown->weightedScore;
            }

            $contribution = $sheetScore * ($share->percent / 100.0);
            $totalScore += $contribution;

            $assessorResults[] = new AssessorScoreSheetResult(
                assessorRole: $role,
                assessorId: $assessorId,
                sharePercent: $share->percent,
                isSubmitted: true,
                sheetScore: $sheetScore,
                weightedContribution: $contribution,
                items: $breakdowns,
            );
        }

        $isComplete = $pendingRoles === [];

        return new ComponentScoreRecap(
            studentId: $studentId,
            componentName: $componentName,
            assessors: $assessorResults,
            pendingAssessorRoles: $pendingRoles,
            isComplete: $isComplete,
            totalScore: $isComplete ? $totalScore : null,
        );
    }

    /**
     * Hitung nilai sementara kegiatan dari komponen sidang dan bimbingan tanpa pembulatan antara (AC-F08.5-02).
     * Bobot dinormalisasi terhadap jumlah bobot komponen kegiatan (mis. NS 40 dan NB 45 → dibagi 85).
     *
     * @param  array<string, float>  $componentWeights  kode komponen => bobot (> 0)
     * @param  array<string, ?float>  $componentScores  kode komponen => nilai (0–100 atau null)
     *
     * @throws ValidationException 422 bila ada nilai komponen di luar rentang 0–100
     * @throws RuleViolationException 409 bila daftar bobot kosong atau ada bobot <= 0
     */
    public function calculateProvisionalScore(
        int $studentId,
        array $componentWeights,
        array $componentScores,
    ): ProvisionalStageScore {
        if ($componentWeights === []) {
            throw RuleViolationException::because([
                new Reason('empty_provisional_weights', 'Bobot komponen nilai sementara tidak boleh kosong.'),
            ]);
        }

        $weightSum = 0.0;
        foreach ($componentWeights as $code => $weight) {
            if ($weight <= 0.0 || is_nan($weight) || is_infinite($weight)) {
                throw RuleViolationException::because([
                    new Reason('invalid_provisional_weight', "Bobot komponen {$code} harus lebih dari 0."),
                ]);
            }
            $weightSum += $weight;
        }

        $resolvedScores = [];
        $missing = [];
        $weightedSum = 0.0;

        foreach ($componentWeights as $code => $weight) {
            $score = $componentScores[$code] ?? null;
            $resolvedScores[$code] = $score;

            if ($score === null) {
                $missing[] = $code;

                continue;
            }

            if (is_nan($score) || is_infinite($score) || $score < 0.0 || $score > 100.0) {
                throw ValidationException::withMessages([
                    "components.{$code}" => "Nilai komponen {$code} harus berada di antara 0 sampai 100.",
                ]);
            }

            $weightedSum += $score * $weight;
        }

        $isComplete = $missing === [];

        return new ProvisionalStageScore(
            studentId: $studentId,
            componentScores: $resolvedScores,
            missingComponents: $missing,
            isComplete: $isComplete,
            score: $isComplete ? $weightedSum / $weightSum : null,
        );
    }

    /**
     * @param  list<RubricItemScore>  $items
     * @return list<RubricItemBreakdown>
     */
    private function evaluateRubricItems(array $items): array
    {
        if ($items === []) {
            throw RuleViolationException::because([
                new Reason('empty_rubric_items', 'Daftar butir rubrik penilaian tidak boleh kosong.'),
            ]);
        }

        $seenCodes = [];
        $totalWeight = 0.0;
        $breakdowns = [];

        foreach ($items as $item) {
            if (isset($seenCodes[$item->code])) {
                throw RuleViolationException::because([
                    new Reason('duplicate_rubric_item', "Butir rubrik {$item->code} terduplikasi."),
                ]);
            }
            $seenCodes[$item->code] = true;

            if ($item->weightPercent <= 0.0 || $item->weightPercent > 100.0) {
                throw RuleViolationException::because([
                    new Reason('invalid_rubric_weight', "Bobot butir {$item->label} harus lebih dari 0 dan maksimal 100."),
                ]);
            }

            if (is_nan($item->score) || is_infinite($item->score) || $item->score < 0.0 || $item->score > 100.0) {
                throw ValidationException::withMessages([
                    "items.{$item->code}" => "Nilai butir {$item->label} harus berada di antara 0 sampai 100.",
                ]);
            }

            $totalWeight += $item->weightPercent;
            $breakdowns[] = new RubricItemBreakdown(
                code: $item->code,
                label: $item->label,
                weightPercent: $item->weightPercent,
                score: $item->score,
                weightedScore: $item->score * ($item->weightPercent / 100.0),
            );
        }

        if (abs($totalWeight - 100.0) > self::WEIGHT_TOLERANCE) {
            throw RuleViolationException::because([
                new Reason('invalid_rubric_total_weight', "Total bobot butir rubrik harus 100%, saat ini {$totalWeight}%."),
            ]);
        }

        return $breakdowns;
    }

    /**
     * @param  list<AssessorShare>  $shares
     */
    private function validateShares(array $shares): void
    {
        if ($shares === []) {
            throw RuleViolationException::because([
                new Reason('empty_assessor_shares', 'Porsi penilai komponen tidak boleh kosong.'),
            ]);
        }

        $seenRoles = [];
        $totalPercent = 0.0;

        foreach ($shares as $share) {
            if (isset($seenRoles[$share->assessorRole])) {
                throw RuleViolationException::because([
                    new Reason('duplicate_assessor_share', "Porsi penilai untuk peran {$share->assessorRole} terduplikasi."),
                ]);
            }
            $seenRoles[$share->assessorRole] = true;

            if ($share->percent <= 0.0 || $share->percent > 100.0) {
                throw RuleViolationException::because([
                    new Reason('invalid_assessor_share', "Porsi penilai {$share->assessorRole} harus lebih dari 0 dan maksimal 100."),
                ]);
            }

            $totalPercent += $share->percent;
        }

        if (abs($totalPercent - 100.0) > self::WEIGHT_TOLERANCE) {
            throw RuleViolationException::because([
                new Reason('invalid_total_assessor_share', "Total porsi penilai harus 100%, saat ini {$totalPercent}%."),
            ]);
        }
    }
}
