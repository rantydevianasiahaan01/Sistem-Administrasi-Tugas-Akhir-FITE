<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Guidance\Services;

use App\Modules\Modul1\Contracts\Guidance\GuidanceProgressReader;
use App\Modules\Modul1\Features\Guidance\Models\MeetingMinute;
use DateTimeImmutable;

final class DatabaseGuidanceProgressReader implements GuidanceProgressReader
{
    public function __construct(
        private readonly GuidanceProgressService $progress,
        private readonly GuidanceFormService $forms,
    ) {}

    public function validCount(int $groupId, int $studentId): int
    {
        return $this->progress->validCount($groupId, $studentId);
    }

    public function formApproved(int $groupId, int $studentId, string $phase): bool
    {
        return $this->forms->approvedFor($groupId, $studentId, $phase);
    }

    public function lastApprovedMeeting(int $groupId): ?DateTimeImmutable
    {
        $d = MeetingMinute::query()->where('ta_group_id', $groupId)->where('status', 'approved')->max('meeting_date');

        return $d ? new DateTimeImmutable((string) $d) : null;
    }
}
