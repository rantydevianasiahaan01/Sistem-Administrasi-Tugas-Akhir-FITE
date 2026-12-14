<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Data;

/**
 * Rekap otomatis nilai satu komponen (mis. NS atau NB) untuk satu mahasiswa (F08.5).
 */
final readonly class ComponentScoreRecap
{
    /**
     * @param  list<AssessorScoreSheetResult>  $assessors
     * @param  list<string>  $pendingAssessorRoles  peran penilai yang belum mengirim nilai
     */
    public function __construct(
        public int $studentId,
        public string $componentName,
        public array $assessors,
        public array $pendingAssessorRoles,
        public bool $isComplete,
        public ?float $totalScore,
    ) {}

    public function displayStatus(): string
    {
        return $this->isComplete ? 'Lengkap' : 'Belum dinilai';
    }
}
