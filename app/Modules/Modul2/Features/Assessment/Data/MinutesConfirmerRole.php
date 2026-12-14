<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Data;

/**
 * Peran dosen yang mengonfirmasi berita acara (ERD Modul 2 v2.1 minutes_confirmations.lecturer_role).
 * Pembimbing 1 bertindak sebagai Ketua Sidang pengunggah, sehingga tidak ikut mengonfirmasi.
 */
enum MinutesConfirmerRole: string
{
    case Supervisor2 = 'supervisor_2';
    case Examiner1 = 'examiner_1';
    case Examiner2 = 'examiner_2';

    public function label(): string
    {
        return match ($this) {
            self::Supervisor2 => 'Pembimbing 2',
            self::Examiner1 => 'Penguji 1',
            self::Examiner2 => 'Penguji 2',
        };
    }
}
