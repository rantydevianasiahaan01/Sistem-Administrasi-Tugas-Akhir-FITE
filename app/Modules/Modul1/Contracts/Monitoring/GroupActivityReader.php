<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Contracts\Monitoring;

use App\Contracts\Modul1\Groups\GroupSummary;

/**
 * Kontrak internal Modul 1 (disediakan Monitoring, dipakai Dashboard): status keaktifan bimbingan kelompok
 * (FR-M04-08) — aktif / peringatan (1 minggu tanpa aktivitas) / tidak_aktif (≥ N minggu) / belum (pembimbing belum
 * dipublikasikan) — beserta jumlah minggu tanpa MoM disetujui maupun LA.
 */
interface GroupActivityReader
{
    /** @return array{status: 'aktif'|'peringatan'|'tidak_aktif'|'belum', weeks: int} */
    public function activity(GroupSummary $group): array;
}
