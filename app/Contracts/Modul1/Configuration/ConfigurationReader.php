<?php

declare(strict_types=1);

// Disalin apa adanya dari Spesifikasi Kontrak Publik Modul 1 v1.0 (30 Nov 2026) §3.
// Bila berkas ini sudah ada di repo (pekerjaan F3), pakai yang di repo.

namespace App\Contracts\Modul1\Configuration;

use App\Contracts\Modul1\Common\ResourceNotFoundException;

interface ConfigurationReader
{
    /** @throws ResourceNotFoundException */
    public function snapshotForGroup(int $groupId): GroupConfigSnapshot;

    /**
     * @return list<RequiredDocument> hanya yang aktif
     *
     * @throws ResourceNotFoundException
     */
    public function requiredDocumentsForStage(int $groupId, int $stageId): array;
}
