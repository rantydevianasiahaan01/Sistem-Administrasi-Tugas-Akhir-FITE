<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Data;

/**
 * Hasil akhir sesi dari berita acara (ERD assessment_minutes.outcome: passed, failed).
 */
enum MinutesOutcome: string
{
    case Passed = 'passed';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Passed => 'Lulus',
            self::Failed => 'Gagal',
        };
    }
}
