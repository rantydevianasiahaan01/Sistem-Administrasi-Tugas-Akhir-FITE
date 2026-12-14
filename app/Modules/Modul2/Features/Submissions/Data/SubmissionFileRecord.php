<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Submissions\Data;

use DateTimeImmutable;

/**
 * Metadata berkas yang diunggah mahasiswa pada pengajuan seminar/sidang (F06.1).
 */
final readonly class SubmissionFileRecord
{
    public function __construct(
        public int $id,
        public int $cycle,
        public int $fileId,
        public string $label,
        public string $originalName,
        public string $storedName,
        public int $sizeBytes,
        public string $checksumSha256,
        public int $uploadedBy,
        public string $uploadedByName,
        public DateTimeImmutable $uploadedAt,
    ) {}

    public function formattedSize(): string
    {
        if ($this->sizeBytes >= 1048576) {
            return number_format($this->sizeBytes / 1048576, 2, ',', '.').' MB';
        }

        return max(1, (int) round($this->sizeBytes / 1024)).' KB';
    }
}
