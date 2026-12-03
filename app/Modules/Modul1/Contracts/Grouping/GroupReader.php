<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Contracts\Grouping;

/**
 * Kontrak internal (disediakan Grouping; architect.md §5.2). Baca daftar kelompok tanpa
 * menyentuh ta_groups langsung. Detail satu kelompok tetap lewat GroupAccessGate::summary().
 */
interface GroupReader
{
    /** @return list<int> id kelompok di prodi itu (opsional: satu periode), urut id */
    public function groupIdsInProgram(int $studyProgramId, ?int $periodId = null): array;
}
