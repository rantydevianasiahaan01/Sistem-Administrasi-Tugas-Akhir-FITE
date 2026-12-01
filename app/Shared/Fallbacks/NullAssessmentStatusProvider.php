<?php

declare(strict_types=1);

namespace App\Shared\Fallbacks;

use App\Contracts\Modul2\Assessment\AssessmentStatusProvider;

/**
 * Dipakai Modul 1 sampai Kelompok 5 mendaftarkan implementasi asli.
 * Daftar kosong dibaca sebagai "semua tahap belum dimulai".
 */
final class NullAssessmentStatusProvider implements AssessmentStatusProvider
{
    public function forGroup(int $groupId): array
    {
        return [];
    }

    public function forGroups(array $groupIds): array
    {
        return array_fill_keys($groupIds, []);
    }
}
