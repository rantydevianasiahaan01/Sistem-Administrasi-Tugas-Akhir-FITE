<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Contracts\Grouping;

use App\Contracts\Modul1\Common\RuleViolationException;
use Illuminate\Validation\ValidationException;

/**
 * Kontrak internal (disediakan Grouping, dipakai Titles; Route API §17.2, FR-M03-04).
 * Menetapkan Pembimbing 1 (wajib) dan Pembimbing 2 (opsional) sebuah kelompok, BELUM publik.
 * Pembimbing lama yang aktif dicabut (is_active = false, revoked_at), bukan dihapus.
 * Pemanggil membungkusnya dalam transaksi bila perlu atomik dengan perubahan lain.
 */
interface SupervisorAssignmentService
{
    /**
     * @throws ValidationException dosen tidak aktif / bukan dosen prodi kelompok (422)
     * @throws RuleViolationException P1 = P2, kelompok sudah dipublikasikan (409)
     */
    public function assign(
        int $groupId,
        int $primaryId,
        ?int $secondaryId,
        int $actorId,
        ?int $sourceProposalId = null,
        ?string $quotaOverrideReason = null,
    ): void;

    /**
     * Publikasikan pembimbing beberapa kelompok sekaligus (FR-M03-04 AC4). Kelompok prodi lain atau yang
     * belum punya Pembimbing 1 dilewati dan dilaporkan, tidak menggagalkan yang lain.
     *
     * @param  list<int>  $groupIds
     * @return array{published: list<int>, skipped: list<array{group_id: int, code: string, message: string}>}
     */
    public function publishMany(int $studyProgramId, array $groupIds): array;

    /**
     * Beban bimbingan dosen pada periode kelompok tsb. (FR-M03-06), tidak termasuk kelompok itu sendiri.
     *
     * @return array{load: int, quota: int|null, per: string, full: bool}
     */
    public function loadFor(int $lecturerId, int $groupId): array;

    /**
     * Pembimbing aktif yang sudah ditetapkan (termasuk yang belum dipublikasikan), Pembimbing 1 lebih dulu.
     *
     * @param  list<int>  $groupIds
     * @return array<int, list<array{name: string, role: string}>> groupId => daftar pembimbing (role supervisor_1|supervisor_2)
     */
    public function assignedSupervisors(array $groupIds): array;
}
