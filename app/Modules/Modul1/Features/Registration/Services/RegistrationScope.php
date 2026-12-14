<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Registration\Services;

use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\MasterData\PeriodData;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Models\User;
use App\Modules\Modul1\Features\Registration\Models\TaRegistration;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Prodi sebuah pendaftaran ditentukan oleh periodenya (academic_periods milik MasterData → PeriodReader).
 * Juga batas prodi-periode untuk route `CP/eligibility-requirements` (Route API v3 §5, R3).
 */
final class RegistrationScope
{
    /** @var array<int, int|null> */
    private array $programOfPeriod = [];

    public function __construct(private readonly PeriodReader $periods) {}

    public function programOf(TaRegistration $r): ?int
    {
        $pid = $r->academic_period_id;

        return $this->programOfPeriod[$pid] ??= $this->periods->find($pid)?->studyProgramId;
    }

    /** @return list<int> id periode yang boleh dilihat aktor di antrean; null = semua (BAAF) */
    public function periodIdsFor(User $actor, ?int $studyProgramId = null): ?array
    {
        if ($actor->isBaaf()) {
            return $studyProgramId === null ? null
                : array_map(fn ($p) => $p->id, $this->periods->forStudyProgram($studyProgramId));
        }
        if ($actor->isCoordinator() && $actor->study_program_id !== null) {
            return array_map(fn ($p) => $p->id, $this->periods->forStudyProgram($actor->study_program_id));
        }

        return [];
    }

    /** Periode aktif prodi mahasiswa (pendaftaran selalu untuk periode aktif, FR-M02-01). */
    public function activePeriodOf(User $student): ?PeriodData
    {
        return $student->study_program_id !== null ? $this->periods->activePeriod($student->study_program_id) : null;
    }

    public function period(int $periodId): ?PeriodData
    {
        return $this->periods->find($periodId);
    }

    /** CP = prodi + periode di URL; periode harus milik prodi itu, bila tidak 404. */
    public function configPeriod(int $studyProgramId, int $periodId): PeriodData
    {
        $period = $this->periods->find($periodId);
        if ($period === null || $period->studyProgramId !== $studyProgramId) {
            throw new ResourceNotFoundException('Periode tidak ditemukan untuk prodi ini.');
        }

        return $period;
    }

    /** Mengubah syarat kelayakan: hanya Koordinator TA prodi itu (FR-M01-05). */
    public function authorizeConfigEdit(User $user, int $studyProgramId): void
    {
        if (! $user->isCoordinatorOf($studyProgramId)) {
            throw new AccessDeniedHttpException('Hanya Koordinator TA prodi ini yang dapat mengubah syarat kelayakan.');
        }
    }

    /** Melihat syarat kelayakan: Koordinator prodi, BAAF, dan akun aktif prodi itu (Route API §5). */
    public function canReadConfig(User $user, int $studyProgramId): bool
    {
        return $user->is_active && ($user->isBaaf() || $user->study_program_id === $studyProgramId);
    }

    public function authorizeConfigRead(User $user, int $studyProgramId): void
    {
        if (! $this->canReadConfig($user, $studyProgramId)) {
            throw new AccessDeniedHttpException('Anda tidak berhak melihat syarat kelayakan prodi ini.');
        }
    }
}
