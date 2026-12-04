<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Revisions\Data;

/**
 * Status revisi pasca sidang (ERD revisions.status: open, submitted, returned, completed).
 */
enum RevisionStatus: string
{
    case Open = 'open';
    case Submitted = 'submitted';
    case Returned = 'returned';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Menunggu kiriman mahasiswa',
            self::Submitted => 'Menunggu persetujuan',
            self::Returned => 'Dikembalikan untuk perbaikan',
            self::Completed => 'Selesai',
        };
    }
}
