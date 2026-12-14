<?php

declare(strict_types=1);

namespace App\Contracts\Modul2\Assessment;

use DateTimeImmutable;

final readonly class StageAssessmentStatus
{
    public function __construct(
        public int $groupId,
        public int $stageId,
        public AssessmentPhase $phase,
        public ?DateTimeImmutable $scheduledAt,
        public ?string $resultLabel,
    ) {}
}
