<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\FinalGrades\Data;

/**
 * Hasil rekap nilai akhir satu mahasiswa untuk satu fase (TA-I atau TA-II) (F10.2).
 */
final readonly class StudentPhaseGradeRecap
{
    /**
     * @param  list<FinalGradeComponentBreakdown>  $components
     * @param  list<string>  $missingComponents  kode komponen yang belum tersedia
     */
    public function __construct(
        public int $studentId,
        public PhaseCode $phase,
        public array $components,
        public array $missingComponents,
        public bool $isComplete,
        public ?float $finalScore,
        public GradeConversionResult $grade,
    ) {}
}
