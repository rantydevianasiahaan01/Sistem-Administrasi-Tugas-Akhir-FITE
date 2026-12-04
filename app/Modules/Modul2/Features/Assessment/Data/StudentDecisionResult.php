<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Data;

/**
 * Keputusan hasil satu mahasiswa pada satu versi berita acara (ERD assessment_results).
 */
final readonly class StudentDecisionResult
{
    public function __construct(
        public int $studentId,
        public ?float $provisionalScore,
        public ?int $suggestedClassificationId,
        public int $resultClassificationId,
        public bool $isPassed,
        public bool $requiresRevision,
        public bool $carriedOver,
        public ?int $carriedFromResultId,
    ) {}
}
