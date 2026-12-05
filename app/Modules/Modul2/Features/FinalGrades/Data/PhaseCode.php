<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\FinalGrades\Data;

/**
 * Fase penilaian Tugas Akhir (ERD final_grades.phase: ta_1, ta_2).
 */
enum PhaseCode: string
{
    case Ta1 = 'ta_1';
    case Ta2 = 'ta_2';

    public function label(): string
    {
        return match ($this) {
            self::Ta1 => 'TA-I',
            self::Ta2 => 'TA-II',
        };
    }
}
