<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Data;

/**
 * Status kunci lembar nilai (ERD Modul 2 v2.0 score_sheets.status: draft, locked, unlocked).
 */
enum ScoreLockStatus: string
{
    case Draft = 'draft';
    case Locked = 'locked';
    case Unlocked = 'unlocked';

    public function isLocked(): bool
    {
        return $this === self::Locked;
    }

    public function canBeLocked(): bool
    {
        return $this === self::Draft || $this === self::Unlocked;
    }

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Locked => 'Terkunci',
            self::Unlocked => 'Dibuka kembali',
        };
    }
}
