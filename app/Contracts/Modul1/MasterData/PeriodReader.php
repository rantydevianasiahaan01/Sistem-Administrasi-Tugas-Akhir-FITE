<?php

declare(strict_types=1);

// Disalin apa adanya dari Spesifikasi Kontrak Publik Modul 1 v1.0 (30 Nov 2026) §3.
// Bila berkas ini sudah ada di repo (pekerjaan F3), pakai yang di repo.

namespace App\Contracts\Modul1\MasterData;

use App\Contracts\Modul1\Common\ResourceNotFoundException;

interface PeriodReader
{
    public function activePeriod(int $studyProgramId): ?PeriodData;

    public function find(int $periodId): ?PeriodData;

    /** @return list<PeriodData> terbaru dulu */
    public function forStudyProgram(int $studyProgramId): array;

    /** @throws ResourceNotFoundException */
    public function studyProgram(int $studyProgramId): StudyProgramData;

    /** @return list<StudyProgramData> */
    public function studyPrograms(bool $activeOnly = true): array;
}
