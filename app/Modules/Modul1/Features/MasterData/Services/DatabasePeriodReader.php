<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\MasterData\Services;

use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\MasterData\PeriodData;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Contracts\Modul1\MasterData\StudyProgramData;
use App\Shared\Support\RequestMemo;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Implementasi asli PeriodReader (kontrak publik §3.9) milik fitur MasterData
 * (pemilik study_programs, academic_periods). Diserahkan ke pemilik T4-33 untuk ditinjau;
 * menggantikan FakePeriodReader begitu didaftarkan di MasterData/bindings.php.
 */
final class DatabasePeriodReader implements PeriodReader
{
    public function __construct(private readonly RequestMemo $memo) {}

    public function activePeriod(int $studyProgramId): ?PeriodData
    {
        return $this->memo->remember("period.active.$studyProgramId", function () use ($studyProgramId) {
            $row = DB::table('academic_periods')
                ->where('study_program_id', $studyProgramId)->where('status', 'active')->first();

            return $row ? $this->period($row) : null;
        });
    }

    public function find(int $periodId): ?PeriodData
    {
        return $this->memo->remember("period.$periodId", function () use ($periodId) {
            $row = DB::table('academic_periods')->where('id', $periodId)->first();

            return $row ? $this->period($row) : null;
        });
    }

    public function forStudyProgram(int $studyProgramId): array
    {
        return $this->memo->remember("period.program.$studyProgramId", fn () => DB::table('academic_periods')
            ->where('study_program_id', $studyProgramId)
            ->orderByDesc('start_date')->get()
            ->map(fn ($r) => $this->period($r))->values()->all());
    }

    public function studyProgram(int $studyProgramId): StudyProgramData
    {
        $program = $this->memo->remember("program.$studyProgramId", function () use ($studyProgramId) {
            $row = DB::table('study_programs')->where('id', $studyProgramId)->first();

            return $row ? $this->program($row) : null;
        });

        return $program ?? throw new ResourceNotFoundException("Prodi $studyProgramId tidak ditemukan.");
    }

    public function studyPrograms(bool $activeOnly = true): array
    {
        return $this->memo->remember('programs.'.($activeOnly ? 'active' : 'all'), fn () => DB::table('study_programs')
            ->when($activeOnly, fn ($q) => $q->where('is_active', true))
            ->orderBy('code')->get()
            ->map(fn ($r) => $this->program($r))->values()->all());
    }

    private function period(object $r): PeriodData
    {
        return new PeriodData(
            id: (int) $r->id,
            studyProgramId: (int) $r->study_program_id,
            name: (string) $r->name,
            semester: (string) $r->semester,
            startDate: new DateTimeImmutable((string) $r->start_date),
            endDate: new DateTimeImmutable((string) $r->end_date),
            isActive: $r->status === 'active',
        );
    }

    private function program(object $r): StudyProgramData
    {
        return new StudyProgramData((int) $r->id, (string) $r->code, (string) $r->name, (bool) $r->is_active);
    }
}
