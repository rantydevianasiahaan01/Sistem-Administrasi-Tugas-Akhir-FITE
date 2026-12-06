<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grading\Services;

use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\MasterData\PeriodData;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Models\User;
use App\Modules\Modul1\Contracts\Configuration\StageDirectory;
use App\Modules\Modul1\Contracts\Configuration\StageRef;
use Illuminate\Contracts\Container\Container;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Hak akses dan batas prodi-periode-tahap untuk konfigurasi penilaian (Route API v3 §5, R3).
 * Sengaja tidak memakai ConfigurationScope (Grading L1 tidak bergantung pada Configuration L2);
 * tahap dibaca lewat kontrak internal StageDirectory.
 * - Ubah: hanya Koordinator TA prodi itu (FR-M01-06).
 * - Lihat: Koordinator prodi itu dan BAAF.
 */
final class GradingScope
{
    public function __construct(
        private readonly PeriodReader $periods,
        private readonly Container $app,
    ) {}

    /** @throws ResourceNotFoundException periode bukan milik prodi di URL */
    public function period(int $studyProgramId, int $periodId): PeriodData
    {
        $this->periods->studyProgram($studyProgramId);
        $period = $this->periods->find($periodId);
        if ($period === null || $period->studyProgramId !== $studyProgramId) {
            throw new ResourceNotFoundException('Periode tidak ditemukan untuk prodi ini.');
        }

        return $period;
    }

    /** @throws ResourceNotFoundException tahap bukan milik periode */
    public function stage(int $periodId, int $stageId): StageRef
    {
        $stage = $this->directory()?->find($stageId);
        if ($stage === null || $stage->periodId !== $periodId) {
            throw new ResourceNotFoundException('Tahap tidak ditemukan pada periode ini.');
        }

        return $stage;
    }

    /** @return list<StageRef> urut `order` */
    public function stages(int $periodId): array
    {
        return $this->directory()?->forPeriod($periodId) ?? [];
    }

    public function canEdit(User $user, int $studyProgramId): bool
    {
        return $user->isCoordinatorOf($studyProgramId);
    }

    public function canView(User $user, int $studyProgramId): bool
    {
        return $this->canEdit($user, $studyProgramId) || ($user->isBaaf() && $user->is_active);
    }

    public function authorizeEdit(User $user, int $studyProgramId): void
    {
        if (! $this->canEdit($user, $studyProgramId)) {
            throw new AccessDeniedHttpException('Hanya Koordinator TA prodi ini yang dapat mengubah komponen penilaian.');
        }
    }

    public function authorizeView(User $user, int $studyProgramId): void
    {
        if (! $this->canView($user, $studyProgramId)) {
            throw new AccessDeniedHttpException('Anda tidak berhak melihat komponen penilaian prodi ini.');
        }
    }

    private function directory(): ?StageDirectory
    {
        return $this->app->bound(StageDirectory::class) ? $this->app->make(StageDirectory::class) : null;
    }
}
