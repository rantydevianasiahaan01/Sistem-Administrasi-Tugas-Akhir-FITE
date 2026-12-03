<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Data;

use App\Contracts\Modul1\Configuration\ResultClassification;

/**
 * Pemetaan kategori keputusan dari snapshot konfigurasi ke makna kelulusan & revisi (AC-F08.6-02).
 */
final readonly class ClassificationRule
{
    public function __construct(
        public int $classificationId,
        public string $name,
        public bool $isPassed,
        public bool $requiresRevision,
    ) {}

    public static function fromResultClassification(ResultClassification $classification): self
    {
        $normalized = mb_strtolower($classification->name);
        $isFailed = str_contains($normalized, 'tidak lulus');
        $isWithoutRevision = str_contains($normalized, 'tanpa');
        $requiresRevision = ! $isFailed
            && ! $isWithoutRevision
            && (str_contains($normalized, 'perbaikan') || str_contains($normalized, 'revisi'));

        return new self(
            classificationId: $classification->id,
            name: $classification->name,
            isPassed: ! $isFailed,
            requiresRevision: $requiresRevision,
        );
    }
}
