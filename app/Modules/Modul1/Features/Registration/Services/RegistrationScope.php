<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Registration\Services;

use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Models\User;
use App\Modules\Modul1\Features\Registration\Models\TaRegistration;

/** Prodi sebuah pendaftaran ditentukan oleh periodenya (academic_periods milik MasterData → PeriodReader). */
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
}
