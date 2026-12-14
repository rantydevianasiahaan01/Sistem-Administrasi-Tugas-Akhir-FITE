<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Documents;

interface DocumentReader
{
    /**
     * Seluruh item checklist tahap, termasuk yang belum diunggah.
     *
     * @return list<SubmittedDocument>
     */
    public function forStage(int $groupId, int $stageId): array;
}
