<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Data;

/**
 * Status kunci lembar nilai (ERD score_sheets.status: draft, submitted, unlocked).
 */
enum ScoreLockStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Unlocked = 'unlocked';

    public function isLocked(): bool
    {
        return $this === self::Submitted;
    }

    public function canBeLocked(): bool
    {
        return $this === self::Draft || $this === self::Unlocked;
    }

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Submitted => 'Terkunci',
            self::Unlocked => 'Dibuka kembali',
        };
    }
}
