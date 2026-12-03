<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Contracts\Grading;

/**
 * Kontrak internal (disediakan Grading, Sprint 5). Dipakai Configuration untuk menyusun snapshot.
 * Sebelum Grading ada, Configuration memakai daftar kosong.
 */
interface GradingConfigReader
{
    /**
     * @return array{
     *   assessment_components: list<array<string,mixed>>,
     *   grade_scales: list<array<string,mixed>>,
     *   result_classifications: list<array<string,mixed>>
     * }
     */
    public function forPeriod(int $studyProgramId, int $periodId): array;
}
