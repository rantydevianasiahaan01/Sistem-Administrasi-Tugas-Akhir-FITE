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
}
