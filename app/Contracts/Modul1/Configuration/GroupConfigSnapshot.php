<?php

declare(strict_types=1);

// Disalin apa adanya dari Spesifikasi Kontrak Publik Modul 1 v1.0 (30 Nov 2026) §3.
// Bila berkas ini sudah ada di repo (pekerjaan F3), pakai yang di repo.

namespace App\Contracts\Modul1\Configuration;

use App\Contracts\Modul1\Common\ResourceNotFoundException;

final readonly class GroupConfigSnapshot
{
    /**
     * @param array<string,mixed>        $parameters parameter prodi (informatif)
     * @param list<StageConfig>          $stages
     * @param list<GradeBand>            $gradeScale
     * @param list<ResultClassification> $classifications
     */
    public function __construct(
        public int $groupId,
        public int $version,
        public array $parameters,
        public array $stages,
        public array $gradeScale,
        public array $classifications,
    ) {}

    /** @throws ResourceNotFoundException */
    public function stage(int $stageId): StageConfig
    {
        foreach ($this->stages as $stage) {
            if ($stage->id === $stageId) {
                return $stage;
            }
        }

        throw new ResourceNotFoundException("Tahap $stageId tidak ada di snapshot kelompok {$this->groupId}.");
    }

    public function gradeFor(float $score): ?GradeBand
    {
        foreach ($this->gradeScale as $band) {
            if ($score >= $band->minScore && $score <= $band->maxScore) {
                return $band;
            }
        }

        return null;
    }
}
