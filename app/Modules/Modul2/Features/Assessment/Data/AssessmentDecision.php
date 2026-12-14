<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Data;

use DateTimeImmutable;

/**
 * Keputusan resmi satu jadwal sidang (baris assessment_results, F08.6 v2.1).
 * Baru terbentuk setelah versi terbaru berita acara dikonfirmasi lengkap oleh seluruh dosen wajib.
 */
final readonly class AssessmentDecision
{
    public function __construct(
        public int $minutesVersion,
        public string $minutesNumber,
        public AssessmentOutcome $outcome,
        public int $decidedBy,
        public DateTimeImmutable $decidedAt,
    ) {}

    public function opensRevision(): bool
    {
        return $this->outcome->opensRevision();
    }

    public function requiresResubmission(): bool
    {
        return $this->outcome->requiresResubmission();
    }
}
