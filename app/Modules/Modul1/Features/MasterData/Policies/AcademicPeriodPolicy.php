<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\MasterData\Policies;

use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\MasterData\Models\AcademicPeriod;

/**
 * Periode akademik (FR-M00-04; Route API §4.3, R3).
 * - Lihat: Koordinator (prodinya) dan BAAF (semua prodi).
 * - Buat/ubah/aktivasi/nonaktif/hapus: hanya Koordinator TA aktif prodi periode itu.
 *   BAAF = 403 (AC4).
 */
final class AcademicPeriodPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && in_array($user->account_type, [AccountType::Coordinator, AccountType::Baaf], true);
    }

    public function view(User $user, AcademicPeriod $period): bool
    {
        return $user->isBaaf() ? (bool) $user->is_active : $user->isCoordinatorOf($period->study_program_id);
    }

    public function create(User $user, int $studyProgramId): bool
    {
        return $user->isCoordinatorOf($studyProgramId);
    }

    public function update(User $user, AcademicPeriod $period): bool
    {
        return $user->isCoordinatorOf($period->study_program_id);
    }

    public function delete(User $user, AcademicPeriod $period): bool
    {
        return $this->update($user, $period);
    }
}
