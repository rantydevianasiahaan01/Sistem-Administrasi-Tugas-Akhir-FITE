<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Submissions\Data;

/**
 * Satu baris berkas pada kartu "Berkas pengajuan" di halaman Persetujuan Pembimbing 1 (F06.3).
 */
final readonly class SupervisorReviewFileRow
{
    public function __construct(
        public string $key,
        public string $label,
        public string $fileName,
        public string $sizeLabel,
        public ?int $fileId = null,
    ) {}
}
