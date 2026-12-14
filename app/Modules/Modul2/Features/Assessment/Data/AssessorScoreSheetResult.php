<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Data;

/**
 * Rincian nilai satu penilai untuk satu komponen penilaian (F08.5).
 * Penilai yang belum mengirim berstatus "Belum dinilai", bukan 0 (AC-F08.5-03).
 */
final readonly class AssessorScoreSheetResult
{
    /**
     * @param  list<RubricItemBreakdown>  $items
     */
    public function __construct(
        public string $assessorRole,
        public ?int $assessorId,
        public float $sharePercent,
        public bool $isSubmitted,
        public ?float $sheetScore,
        public ?float $weightedContribution,
        public array $items,
    ) {}

    public function displayStatus(): string
    {
        return $this->isSubmitted ? 'Terkirim' : 'Belum dinilai';
    }
}
