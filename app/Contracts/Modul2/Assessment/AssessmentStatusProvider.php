<?php

declare(strict_types=1);

namespace App\Contracts\Modul2\Assessment;

/**
 * Diimplementasikan Kelompok 5; dibaca Dashboard dan Workspace Modul 1.
 *
 * TODO(Fase 7): samakan tanda tangan dan tipe elemen larik dengan
 * Spesifikasi Kontrak Publik v1.0 §3.13 (StageAssessmentStatus).
 */
interface AssessmentStatusProvider
{
    /** @return list<object> status per tahap; kosong = belum dimulai */
    public function forGroup(int $groupId): array;

    /**
     * @param  list<int>  $groupIds
     * @return array<int, list<object>>
     */
    public function forGroups(array $groupIds): array;
}
