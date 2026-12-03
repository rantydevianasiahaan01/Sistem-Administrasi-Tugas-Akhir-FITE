<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Data;

/**
 * Masukan keputusan satu mahasiswa pada formulir berita acara (F08.6).
 */
final readonly class StudentDecisionInput
{
    public function __construct(
        public int $studentId,
        public int $resultClassificationId,
        public ?float $provisionalScore = null,
        public bool $carriedOver = false,
        public ?int $carriedFromResultId = null,
        public ?int $lockedClassificationId = null,
    ) {}
}
