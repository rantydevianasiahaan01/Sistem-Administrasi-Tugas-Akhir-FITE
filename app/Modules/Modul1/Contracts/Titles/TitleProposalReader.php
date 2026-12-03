<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Contracts\Titles;

/**
 * Kontrak internal (disediakan Titles, dipakai Workspace dan Dashboard; Route API §17.2).
 * Membaca usulan judul tanpa menyentuh tabel title_proposals langsung (R2).
 */
interface TitleProposalReader
{
    /** Usulan aktif (pending_lecturer/selected/approved) kelompok itu; null bila tidak ada. */
    public function activeForGroup(int $groupId): ?TitleProposalSummary;

    /** Usulan terakhir (aktif atau ditolak) — untuk menampilkan alasan penolakan terakhir. */
    public function latestForGroup(int $groupId): ?TitleProposalSummary;

    /**
     * Jumlah usulan berstatus tertentu di kelompok-kelompok itu (dipakai Dashboard:
     * `pending_lecturer` untuk dosen, `selected` untuk antrean Koordinator).
     *
     * @param  list<int>  $groupIds
     */
    public function countByStatus(array $groupIds, string $status): int;
}
