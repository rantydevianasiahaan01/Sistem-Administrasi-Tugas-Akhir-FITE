<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\FinalGrades\Data;

/**
 * Hasil konversi nilai angka ke huruf dan klasifikasi lulus (F10.3).
 */
final readonly class GradeConversionResult
{
    public function __construct(
        public GradeConversionStatus $status,
        public ?float $rawScore,
        public ?int $displayScore,
        public ?string $letter,
        public ?float $gradePoint,
        public ?bool $isPassed,
        public bool $isExtraWindowEligible = false,
    ) {}

    public static function unassessed(): self
    {
        return new self(
            status: GradeConversionStatus::Unassessed,
            rawScore: null,
            displayScore: null,
            letter: null,
            gradePoint: null,
            isPassed: null,
            isExtraWindowEligible: false,
        );
    }

    public function isAssessed(): bool
    {
        return $this->status === GradeConversionStatus::Assessed;
    }

    public function displayLabel(): string
    {
        return $this->letter ?? $this->status->label();
    }
}
