<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Submissions\Data;

use App\Contracts\Modul1\Documents\SubmissionStatus as DocumentStatus;

/**
 * Satu baris berkas pada kartu "Berkas yang ikut diajukan" (F06.1 — PageMhsAjuan).
 */
final readonly class StageDocumentRow
{
    public function __construct(
        public string $key,
        public string $documentName,
        public string $fileName,
        public string $sizeLabel,
        public int $sizeBytes,
        public ?int $fileId,
        public ?string $checksumSha256,
        public DocumentStatus $status,
    ) {}

    public function isUploaded(): bool
    {
        return $this->fileId !== null;
    }
}
