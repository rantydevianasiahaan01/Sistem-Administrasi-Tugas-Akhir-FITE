<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Data;

use DateTimeImmutable;

/**
 * Keputusan hasil satu jadwal sidang oleh Ketua Sidang (baris assessment_results, F08.6).
 * Nomor dan file berita acara diisi terpisah setelah PDF dibuat generator F00.8, sehingga
 * kegagalan PDF tidak menghapus keputusan (AC-F08.6-06).
 */
final readonly class AssessmentDecision
{
    public function __construct(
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
