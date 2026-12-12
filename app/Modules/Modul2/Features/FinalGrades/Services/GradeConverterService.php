<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\FinalGrades\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Configuration\GradeBand;
use App\Contracts\Modul1\Configuration\GroupConfigSnapshot;
use App\Modules\Modul2\Features\FinalGrades\Data\GradeConversionResult;
use App\Modules\Modul2\Features\FinalGrades\Data\GradeConversionStatus;
use Illuminate\Validation\ValidationException;

/**
 * F10.3: konversi nilai angka ke huruf dan klasifikasi lulus berdasarkan skala konfigurasi prodi.
 *
 * - Nilai tampilan dibulatkan ke atas tanpa desimal dan huruf mengikuti angka yang ditampilkan (AC-F10.3-02).
 * - Batas lulus dibaca dari GradeBand::isMinPass pada snapshot konfigurasi, bukan ditanam di kode (SRS-NFR-08).
 * - Mahasiswa yang belum dinilai (null) menghasilkan status Belum dinilai, bukan E (AC-F10.3-03).
 */
final class GradeConverterService
{
    /**
     * Konversi nilai angka ke huruf menggunakan snapshot konfigurasi kelompok.
     *
     * @throws ValidationException 422 bila nilai di luar rentang 0–100
     * @throws RuleViolationException 409 bila skala tidak valid, tumpang tindih, atau tidak mencakup nilai
     */
    public function convertFromSnapshot(?float $rawScore, GroupConfigSnapshot $snapshot): GradeConversionResult
    {
        return $this->convert($rawScore, $snapshot->gradeScale);
    }

    /**
     * Konversi nilai angka ke huruf menggunakan daftar rentang skala nilai.
     *
     * @param  list<GradeBand>  $gradeScale
     *
     * @throws ValidationException 422 bila nilai di luar rentang 0–100
     * @throws RuleViolationException 409 bila skala tidak valid, tumpang tindih, atau tidak mencakup nilai
     */
    public function convert(?float $rawScore, array $gradeScale): GradeConversionResult
    {
        $minPassBand = $this->validateAndFindMinPass($gradeScale);

        if ($rawScore === null) {
            return GradeConversionResult::unassessed();
        }

        if (is_nan($rawScore) || is_infinite($rawScore) || $rawScore < 0.0 || $rawScore > 100.0) {
            throw ValidationException::withMessages([
                'score' => 'Nilai harus berada di antara 0 sampai 100.',
            ]);
        }

        $displayScore = $this->displayScore($rawScore);
        $matched = $this->findBand($displayScore, $gradeScale);

        if ($matched === null) {
            throw RuleViolationException::because([
                new Reason('grade_band_not_found', "Skala nilai tidak mencakup angka {$displayScore}."),
            ]);
        }

        return new GradeConversionResult(
            status: GradeConversionStatus::Assessed,
            rawScore: $rawScore,
            displayScore: $displayScore,
            letter: $matched->letter,
            gradePoint: $matched->gradePoint,
            isPassed: $matched->minScore >= $minPassBand->minScore,
            isExtraWindowEligible: $matched->isMaxExtraWindow,
        );
    }

    /**
     * Validasi daftar GradeBand: tidak kosong, rentang 0–100, tidak tumpang tindih, dan punya tepat satu batas lulus.
     *
     * @param  list<GradeBand>  $gradeScale
     *
     * @throws RuleViolationException 409 bila skala nilai tidak valid
     */
    public function validateScale(array $gradeScale): void
    {
        $this->validateAndFindMinPass($gradeScale);
    }

    /**
     * Pembulatan ke atas tanpa desimal dengan penjaga presisi floating-point (AC-F10.3-02).
     */
    public function displayScore(float $rawScore): int
    {
        return (int) ceil(round($rawScore, 6));
    }

    /**
     * @param  list<GradeBand>  $gradeScale
     */
    private function findBand(int $displayScore, array $gradeScale): ?GradeBand
    {
        foreach ($gradeScale as $band) {
            if ($displayScore >= $band->minScore && $displayScore <= $band->maxScore) {
                return $band;
            }
        }

        return null;
    }

    /**
     * @param  list<GradeBand>  $gradeScale
     *
     * @throws RuleViolationException 409 bila skala nilai tidak valid
     */
    private function validateAndFindMinPass(array $gradeScale): GradeBand
    {
        if ($gradeScale === []) {
            throw RuleViolationException::because([
                new Reason('empty_grade_scale', 'Skala konversi nilai tidak boleh kosong.'),
            ]);
        }

        $minPassBands = [];

        foreach ($gradeScale as $band) {
            if ($band->minScore < 0.0 || $band->maxScore > 100.0 || $band->minScore > $band->maxScore) {
                throw RuleViolationException::because([
                    new Reason(
                        'invalid_grade_band',
                        "Rentang skala untuk huruf {$band->letter} ({$band->minScore}–{$band->maxScore}) tidak valid.",
                    ),
                ]);
            }

            if ($band->isMinPass) {
                $minPassBands[] = $band;
            }
        }

        $sorted = $gradeScale;
        usort($sorted, static fn (GradeBand $a, GradeBand $b): int => $a->minScore <=> $b->minScore);

        for ($i = 1, $count = count($sorted); $i < $count; $i++) {
            $previous = $sorted[$i - 1];
            $current = $sorted[$i];

            if ($current->minScore <= $previous->maxScore) {
                throw RuleViolationException::because([
                    new Reason(
                        'overlapping_grade_scale',
                        "Rentang skala {$previous->letter} ({$previous->minScore}–{$previous->maxScore}) tumpang tindih dengan {$current->letter} ({$current->minScore}–{$current->maxScore}).",
                    ),
                ]);
            }
        }

        if (count($minPassBands) !== 1) {
            throw RuleViolationException::because([
                new Reason('invalid_min_pass_band', 'Skala konversi nilai harus memiliki tepat satu huruf batas lulus.'),
            ]);
        }

        return $minPassBands[0];
    }
}
