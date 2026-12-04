<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Data;

/**
 * Status hasil verifikasi integritas hash SHA-256 (F08.8).
 */
enum IntegrityStatus: string
{
    case Valid = 'valid';
    case Tampered = 'tampered';
    case Unlocked = 'unlocked';

    public function label(): string
    {
        return match ($this) {
            self::Valid => 'Sah',
            self::Tampered => 'Tidak sah (data berubah)',
            self::Unlocked => 'Belum dikunci',
        };
    }
}
