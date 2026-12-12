<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Data;

/**
 * Status lembar masukan dosen (ERD Modul 2 v2.1 feedback_sheets.status).
 */
enum FeedbackSheetStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Submitted => 'Dikirim',
        };
    }
}
