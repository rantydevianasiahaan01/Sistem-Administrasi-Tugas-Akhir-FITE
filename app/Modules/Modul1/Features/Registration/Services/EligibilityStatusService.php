<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Registration\Services;

use App\Modules\Modul1\Contracts\Registration\EligibilityStatusReader;
use App\Modules\Modul1\Contracts\Registration\EligibleStudent;
use App\Modules\Modul1\Features\Registration\Models\TaRegistration;

/** Kontrak internal → Grouping (mahasiswa Layak untuk pembentukan kelompok, FR-M03-02 AC2). */
final class EligibilityStatusService implements EligibilityStatusReader
{
    public function eligibleRegistration(int $studentId, int $periodId): ?EligibleStudent
    {
        $r = TaRegistration::query()
            ->where('student_id', $studentId)->where('academic_period_id', $periodId)->where('status', 'eligible')
            ->first(['id', 'student_id', 'academic_period_id']);

        return $r === null ? null : new EligibleStudent($r->student_id, $r->id, $r->academic_period_id);
    }

    public function eligibleStudents(int $periodId): array
    {
        return TaRegistration::query()
            ->where('academic_period_id', $periodId)->where('status', 'eligible')
            ->orderBy('student_id')
            ->get(['id', 'student_id', 'academic_period_id'])
            ->map(fn (TaRegistration $r) => new EligibleStudent($r->student_id, $r->id, $r->academic_period_id))
            ->values()->all();
    }
}
