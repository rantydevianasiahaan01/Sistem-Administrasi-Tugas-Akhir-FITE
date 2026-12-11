<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Contracts\Documents;

/** Kontrak internal Documents → Monitoring/Dashboard: dokumen yang menunggu validasi Koordinator TA (prototipe v6). */
interface CoordinatorDocumentQueue
{
    /**
     * @param  list<int>  $groupIds
     * @return array<int, int> id kelompok => jumlah dokumen berstatus menunggu validasi Koordinator
     */
    public function waitingCounts(array $groupIds): array;
}
