<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\FinalGrades\Data;

/**
 * Status penilaian saat konversi angka ke huruf (AC-F10.3-03: belum dinilai ≠ E).
 */
enum GradeConversionStatus: string
{
    case Assessed = 'assessed';
    case Unassessed = 'unassessed';

    public function label(): string
    {
        return match ($this) {
            self::Assessed => 'Dinilai',
            self::Unassessed => 'Belum dinilai',
        };
    }
}
