<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Timeline\Services;

use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\MasterData\PeriodData;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Models\AccountType;
use App\Models\User;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Hak akses timeline (FR-M01-03 AC4, AC6). Sengaja tidak memakai ConfigurationScope
 * (larangan impor lintas fitur, R1) — aturannya sama, ditulis ulang di sini.
 * - Ubah/impor: hanya Koordinator TA prodi itu.
 * - Lihat: Koordinator prodi itu, Mahasiswa/Dosen prodi itu, BAAF semua prodi.
 */
final class TimelineScope
{
    public function __construct(private readonly PeriodReader $periods) {}

    /** @throws ResourceNotFoundException */
    public function period(int $studyProgramId, int $periodId): PeriodData
    {
        $this->periods->studyProgram($studyProgramId);
        $period = $this->periods->find($periodId);
        if ($period === null || $period->studyProgramId !== $studyProgramId) {
            throw new ResourceNotFoundException('Periode tidak ditemukan untuk prodi ini.');
        }

        return $period;
    }

    public function canEdit(User $user, int $studyProgramId): bool
    {
        return $user->isCoordinatorOf($studyProgramId);
    }

    public function canView(User $user, int $studyProgramId): bool
    {
        if (! $user->is_active) {
            return false;
        }
        if ($user->isBaaf()) {
            return true;
        }

        return in_array($user->account_type, [AccountType::Coordinator, AccountType::Student, AccountType::Lecturer], true)
            && $user->study_program_id === $studyProgramId;
    }

    public function authorizeEdit(User $user, int $studyProgramId): void
    {
        if (! $this->canEdit($user, $studyProgramId)) {
            throw new AccessDeniedHttpException('Hanya Koordinator TA prodi ini yang dapat mengubah atau mengimpor timeline.');
        }
    }

    public function authorizeView(User $user, int $studyProgramId): void
    {
        if (! $this->canView($user, $studyProgramId)) {
            throw new AccessDeniedHttpException('Anda tidak berhak melihat timeline prodi ini.');
        }
    }
}
