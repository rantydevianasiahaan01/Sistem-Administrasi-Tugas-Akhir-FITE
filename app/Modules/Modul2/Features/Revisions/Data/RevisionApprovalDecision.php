<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Revisions\Data;

/**
 * Keputusan satu dosen atas versi kiriman revisi (ERD revision_approvals.decision: approved, returned).
 */
enum RevisionApprovalDecision: string
{
    case Approved = 'approved';
    case Returned = 'returned';

    public function label(): string
    {
        return match ($this) {
            self::Approved => 'Disetujui',
            self::Returned => 'Dikembalikan',
        };
    }
}
