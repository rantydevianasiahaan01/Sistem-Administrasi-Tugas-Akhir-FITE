<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Fakes;

use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\MasterData\PeriodData;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Contracts\Modul1\MasterData\StudyProgramData;
use DateTimeImmutable;

/** Prodi sama dengan StudyProgramSeeder (1 S1IF, 2 S1SI, 3 S1TE); periode aktif 1 dan periode lama 2 (prodi 1). */
final class FakePeriodReader implements PeriodReader
{
    public function activePeriod(int $studyProgramId): ?PeriodData
    {
        foreach ($this->forStudyProgram($studyProgramId) as $period) {
            if ($period->isActive) {
                return $period;
            }
        }

        return null;
    }

    public function find(int $periodId): ?PeriodData
    {
        foreach ($this->periods() as $period) {
            if ($period->id === $periodId) {
                return $period;
            }
        }

        return null;
    }

    public function forStudyProgram(int $studyProgramId): array
    {
        return array_values(array_filter(
            $this->periods(),
            static fn (PeriodData $p): bool => $p->studyProgramId === $studyProgramId,
        ));
    }

    public function studyProgram(int $studyProgramId): StudyProgramData
    {
        foreach ($this->programs() as $program) {
            if ($program->id === $studyProgramId) {
                return $program;
            }
        }

        throw ResourceNotFoundException::for('Program studi', $studyProgramId);
    }

    public function studyPrograms(bool $activeOnly = true): array
    {
        return array_values(array_filter(
            $this->programs(),
            static fn (StudyProgramData $p): bool => ! $activeOnly || $p->isActive,
        ));
    }

    /** @return list<StudyProgramData> */
    private function programs(): array
    {
        return [
            new StudyProgramData(SampleData::STUDY_PROGRAM_ID, 'S1IF', 'S1 Informatika', true),
            new StudyProgramData(2, 'S1SI', 'S1 Sistem Informasi', true),
            new StudyProgramData(3, 'S1TE', 'S1 Teknik Elektro', true),
        ];
    }

    /** @return list<PeriodData> terbaru dulu */
    private function periods(): array
    {
        return [
            new PeriodData(
                SampleData::PERIOD_ID, SampleData::STUDY_PROGRAM_ID, '2026/2027', 'odd',
                new DateTimeImmutable('2026-08-17'), new DateTimeImmutable('2027-01-31'), true,
            ),
            new PeriodData(
                2, SampleData::STUDY_PROGRAM_ID, '2025/2026', 'even',
                new DateTimeImmutable('2026-02-02'), new DateTimeImmutable('2026-07-31'), false,
            ),
        ];
    }
}
