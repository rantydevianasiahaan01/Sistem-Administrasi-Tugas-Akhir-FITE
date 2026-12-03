<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\MasterData\Data;

/** academic_periods.status (CHECK skema). Satu periode `active` per prodi (BR-35). */
enum PeriodStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Active => 'Aktif',
            self::Inactive => 'Nonaktif',
        };
    }
}
