<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Contracts\Configuration;

/**
 * Kontrak internal Configuration → Documents: dokumen wajib yang setelah disetujui pembimbing masih divalidasi
 * Koordinator TA (kolom required_documents.requires_coordinator_validation; prototipe v6, mis. LA MoM per kegiatan).
 */
interface CoordinatorValidationPolicy
{
    public function requiresCoordinator(int $requiredDocumentId): bool;

    /**
     * @param  list<int>  $requiredDocumentIds
     * @return list<int> bagian dari $requiredDocumentIds yang memerlukan validasi Koordinator
     */
    public function filterRequiringCoordinator(array $requiredDocumentIds): array;
}
