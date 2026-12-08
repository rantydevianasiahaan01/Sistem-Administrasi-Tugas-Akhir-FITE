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

    /** Jumlah kelompok yang judulnya sudah ada tetapi pembimbingnya belum dipublikasikan (lencana Koordinator). */
    public function countAwaitingSupervisors(int $studyProgramId, int $periodId): int;

    /** Waktu pembimbing kelompok dipublikasikan (bimbingan aktif); null bila belum / data lama tanpa catatan waktu. */
    public function supervisorsPublishedAt(int $groupId): ?\DateTimeImmutable;
}
