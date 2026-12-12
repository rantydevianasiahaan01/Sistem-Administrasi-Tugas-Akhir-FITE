<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Registration\Services;

use App\Modules\Modul1\Contracts\Registration\RegistrationQueueReader;
use App\Modules\Modul1\Features\Registration\Models\TaRegistration;

/** Kontrak internal → Dashboard (antrean verifikasi Koordinator, FR-M00-14). */
final class RegistrationQueueService implements RegistrationQueueReader
{
    public function pendingCount(int $periodId): int
    {
        return TaRegistration::query()->where('academic_period_id', $periodId)->where('status', 'pending')->count();
    }

    public function eligibleCount(int $periodId): int
    {
        return TaRegistration::query()->where('academic_period_id', $periodId)->where('status', 'eligible')->count();
    }

    public function submittedCount(int $periodId): int
    {
        return TaRegistration::query()->where('academic_period_id', $periodId)->where('status', '!=', 'draft')->count();
    }

    public function pendingStudentNames(int $periodId, int $limit = 3): array
    {
        return TaRegistration::query()->where('academic_period_id', $periodId)->where('status', 'pending')
            ->with('student:id,name')->orderBy('submitted_at')->limit($limit)->get()
            ->map(fn (TaRegistration $r) => (string) $r->student?->name)->filter()->values()->all();
    }

    public function statusOf(int $studentId, int $periodId): ?string
    {
        return TaRegistration::query()->where('student_id', $studentId)->where('academic_period_id', $periodId)->value('status');
    }

    public function summaryOf(int $studentId, int $periodId): ?array
    {
        $r = TaRegistration::query()->where('student_id', $studentId)->where('academic_period_id', $periodId)->first();

        return $r === null ? null : [
            'status' => $r->status,
            'submitted_at' => $r->submitted_at?->toIso8601String(),
            'decided_at' => $r->decided_at?->toIso8601String(),
            'reason' => $r->decision_reason,
        ];
    }
}
