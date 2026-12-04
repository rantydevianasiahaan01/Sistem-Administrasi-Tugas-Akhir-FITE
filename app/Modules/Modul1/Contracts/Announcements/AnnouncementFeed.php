<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Contracts\Announcements;

/**
 * Kontrak internal (disediakan Announcements). Dipakai Dashboard untuk daftar pengumuman Beranda
 * (FR-M00-14). Hanya pengumuman terbit, belum lewat Exp. Date, dan sesuai target prodi pengguna;
 * disematkan di atas.
 */
interface AnnouncementFeed
{
    /** @return list<AnnouncementSummary> */
    public function latestFor(int $userId, int $limit = 5): array;
}
