<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Titles\Data;

/**
 * Status usulan judul (Route API §7): pending_lecturer → selected → approved;
 * pending_lecturer → rejected; selected → pending_lecturer bila Koordinator menolak pilihan dosen.
 * Tiga status pertama "aktif" (partial unique index title_proposals_one_active_per_group).
 */
enum ProposalStatus: string
{
    case PendingLecturer = 'pending_lecturer';
    case Selected = 'selected';
    case Approved = 'approved';
    case Rejected = 'rejected';

    /** @return list<string> */
    public static function activeValues(): array
    {
        return [self::PendingLecturer->value, self::Selected->value, self::Approved->value];
    }

    public function label(): string
    {
        return match ($this) {
            self::PendingLecturer => 'Menunggu dosen',
            self::Selected => 'Menunggu validasi Koordinator',
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
        };
    }

    /** Kunci x-ui.badge-status. */
    public function badge(): string
    {
        return match ($this) {
            self::PendingLecturer => 'menunggu',
            self::Selected => 'menunggu_validasi',
            self::Approved => 'disetujui',
            self::Rejected => 'ditolak',
        };
    }
}
