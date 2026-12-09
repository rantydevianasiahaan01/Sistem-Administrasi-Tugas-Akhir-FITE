<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Graduation\Data;

/** Satu baris tabel checklist artefak akhir: butir konfigurasi prodi beserta kiriman mahasiswa (bila ada). */
final readonly class ArtifactRow
{
    public function __construct(
        public ChecklistItem $item,
        public ArtifactStatus $status,
        public ?string $content = null,
        public ?int $fileId = null,
        public ?string $note = null,
    ) {}
}
