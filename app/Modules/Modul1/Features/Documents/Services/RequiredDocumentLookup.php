<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Documents\Services;

use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Configuration\ConfigurationReader;
use App\Contracts\Modul1\Configuration\RequiredDocument;

/**
 * Dokumen wajib dibaca HANYA lewat kontrak ConfigurationReader (R2): per tahap
 * (`requiredDocumentsForStage`) dan per kelompok (semua tahap snapshot kelompok).
 */
final class RequiredDocumentLookup
{
    /** @var array<int, array<int, RequiredDocument>> */
    private array $byGroup = [];

    public function __construct(private readonly ConfigurationReader $config) {}

    /**
     * @return list<RequiredDocument> dokumen wajib aktif tahap itu
     *
     * @throws ResourceNotFoundException tahap bukan milik periode kelompok
     */
    public function forStage(int $groupId, int $stageId): array
    {
        return $this->config->requiredDocumentsForStage($groupId, $stageId);
    }

    /** Dokumen wajib aktif mana pun milik kelompok (null bila sudah nonaktif/tidak ada). */
    public function find(int $groupId, int $requiredDocumentId): ?RequiredDocument
    {
        if (! isset($this->byGroup[$groupId])) {
            $this->byGroup[$groupId] = [];
            foreach ($this->config->snapshotForGroup($groupId)->stages as $stage) {
                try {
                    foreach ($this->config->requiredDocumentsForStage($groupId, $stage->id) as $d) {
                        $this->byGroup[$groupId][$d->id] = $d;
                    }
                } catch (ResourceNotFoundException) {
                    // tahap snapshot sudah tidak ada di konfigurasi berjalan
                }
            }
        }

        return $this->byGroup[$groupId][$requiredDocumentId] ?? null;
    }
}
