<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Data;

/**
 * Baris berkas sidang pada tab "Berkas sidang" di halaman Ruang Ujian (F08.1 / F06).
 */
final readonly class ExamDefenseFileRow
{
    public function __construct(
        public string $key,
        public string $label,
        public string $fileName,
        public string $sizeLabel,
        public string $requirementLabel,
        public string $validationLabel,
        public ?int $fileId = null,
        public bool $previewed = false,
    ) {}

    /** Berkas sudah diunggah sehingga dapat dipratinjau; false bila belum diunggah di Modul 1. */
    public function isAvailable(): bool
    {
        return $this->fileId !== null;
    }

    public function subtitle(): string
    {
        $parts = array_values(array_filter([
            $this->fileName,
            $this->sizeLabel,
            $this->requirementLabel,
            $this->validationLabel,
        ], static fn (string $part): bool => $part !== ''));

        return implode(' · ', $parts);
    }
}
