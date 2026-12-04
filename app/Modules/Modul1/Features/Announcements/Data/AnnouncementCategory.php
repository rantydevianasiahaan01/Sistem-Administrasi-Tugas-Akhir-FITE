<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Announcements\Data;

use App\Models\AccountType;

/** Kategori pengumuman (CHECK announcements.category): [FITE], [BAAF], [Koordinator TA], [Info]. */
enum AnnouncementCategory: string
{
    case Fite = 'fite';
    case Baaf = 'baaf';
    case Coordinator = 'coordinator';
    case Info = 'info';

    public function label(): string
    {
        return match ($this) {
            self::Fite => 'FITE',
            self::Baaf => 'BAAF',
            self::Coordinator => 'Koordinator TA',
            self::Info => 'Info',
        };
    }

    /**
     * Kategori yang boleh dipakai jenis akun: BAAF → FITE/BAAF/Info, Koordinator → Koordinator TA/Info.
     *
     * @return list<self>
     */
    public static function allowedFor(?AccountType $type): array
    {
        return match ($type) {
            AccountType::Baaf => [self::Fite, self::Baaf, self::Info],
            AccountType::Coordinator => [self::Coordinator, self::Info],
            default => [],
        };
    }
}
