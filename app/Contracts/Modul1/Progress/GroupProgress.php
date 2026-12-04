<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Progress;

use DateTimeImmutable;

final readonly class GroupProgress
{
    public function __construct(
        public int $groupId,
        public string $groupName,
        public string $officialCode,
        public ?string $currentTitle,
        public string $roomStage,
        public bool $supervisorsPublished,
        public GuidanceProgress $guidance,
        public ?DateTimeImmutable $lastGuidanceAt,
        public ?DateTimeImmutable $lastWeeklyReportAt,
        public int $missingWeeklyReports,
        public bool $isInactive,
    ) {}
}
