<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Services;

use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\MasterData\PeriodData;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Models\User;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Batas prodi dan periode untuk route C = /config/study-programs/{studyProgram} dan
 * CP = C/periods/{period} (Route API v3 §5, R3). Periode harus milik prodi di URL
 * (sejalan dengan FK komposit academic_periods(id, study_program_id)); bila tidak → 404.
 */
final class ConfigurationScope
{
    public function __construct(private readonly PeriodReader $periods) {}

    /** @throws ResourceNotFoundException */
    public function period(int $studyProgramId, ?int $periodId): PeriodData
    {
        $this->periods->studyProgram($studyProgramId); // 404 bila prodi tidak ada

        $period = $periodId === null
            ? $this->periods->activePeriod($studyProgramId)
            : $this->periods->find($periodId);

        if ($period === null || $period->studyProgramId !== $studyProgramId) {
            throw new ResourceNotFoundException($periodId === null
                ? 'Prodi ini belum punya periode aktif. Pilih periode atau aktifkan periode di Master Data.'
                : 'Periode tidak ditemukan untuk prodi ini.');
        }

        return $period;
    }

    /** Mengubah konfigurasi: hanya akun Koordinator TA prodi itu (FR-M01-01 AC4, FR-M01-02 AC4). */
    public function canEdit(User $user, int $studyProgramId): bool
    {
        return $user->isCoordinatorOf($studyProgramId);
    }

    /** Melihat konfigurasi: Koordinator prodi itu atau BAAF (Route API v3 §5). */
    public function canView(User $user, int $studyProgramId): bool
    {
        return $this->canEdit($user, $studyProgramId) || ($user->isBaaf() && $user->is_active);
    }

    /**
     * Membaca data yang juga dibutuhkan mahasiswa/dosen (mis. checklist dokumen wajib, FR-M01-04):
     * Koordinator prodi, BAAF, atau akun aktif prodi itu.
     */
    public function canRead(User $user, int $studyProgramId): bool
    {
        return $this->canView($user, $studyProgramId)
            || ($user->is_active && $user->study_program_id === $studyProgramId);
    }

    public function authorizeRead(User $user, int $studyProgramId): void
    {
        if (! $this->canRead($user, $studyProgramId)) {
            throw new AccessDeniedHttpException('Anda tidak berhak melihat data prodi ini.');
        }
    }

    public function authorizeEdit(User $user, int $studyProgramId): void
    {
        if (! $this->canEdit($user, $studyProgramId)) {
            throw new AccessDeniedHttpException('Hanya Koordinator TA prodi ini yang dapat mengubah konfigurasi.');
        }
    }

    public function authorizeView(User $user, int $studyProgramId): void
    {
        if (! $this->canView($user, $studyProgramId)) {
            throw new AccessDeniedHttpException('Hanya Koordinator TA prodi ini yang dapat mengubah konfigurasi.'); // DEF-M01-001: pesan AC6
        }
    }
}
