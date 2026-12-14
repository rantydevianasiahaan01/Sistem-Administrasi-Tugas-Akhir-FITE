<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Revisions\Data;

/**
 * Status revisi pasca sidang (ERD Modul 2 revisions.status: in_progress, returned, completed).
 *
 * Alur: in_progress → returned (ada dosen mengembalikan) → in_progress (versi baru) … → completed.
 */
enum RevisionStatus: string
{
    case InProgress = 'in_progress';
    case Returned = 'returned';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::InProgress => 'Sedang berjalan',
            self::Returned => 'Dikembalikan untuk perbaikan',
            self::Completed => 'Selesai',
        };
    }
}
