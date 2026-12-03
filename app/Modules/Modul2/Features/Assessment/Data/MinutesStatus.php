<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Data;

/**
 * Status berita acara sidang (ERD assessment_minutes.status: draft, submitted, confirmed).
 */
enum MinutesStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Confirmed = 'confirmed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Submitted => 'Menunggu konfirmasi',
            self::Confirmed => 'Terkonfirmasi',
        };
    }
}
