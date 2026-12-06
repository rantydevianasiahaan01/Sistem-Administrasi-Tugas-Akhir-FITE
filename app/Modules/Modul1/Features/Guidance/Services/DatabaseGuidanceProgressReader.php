<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Guidance\Services;

use App\Modules\Modul1\Contracts\Guidance\GuidanceProgressReader;
use App\Modules\Modul1\Features\Guidance\Models\GuidanceForm;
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

    public function coordinatorQueue(array $groupIds): array
    {
        $forms = GuidanceForm::query()->whereIn('ta_group_id', $groupIds)->where('status', 'pending')
            ->selectRaw('ta_group_id, count(*) as n')->groupBy('ta_group_id')->pluck('n', 'ta_group_id');
        $moms = MeetingMinute::query()->whereIn('ta_group_id', $groupIds)->where('status', 'approved')
            ->selectRaw('ta_group_id, count(*) as n')->groupBy('ta_group_id')->pluck('n', 'ta_group_id');
        $out = [];
        foreach ($groupIds as $id) {
            $out[$id] = ['forms_pending' => (int) ($forms[$id] ?? 0), 'moms_approved' => (int) ($moms[$id] ?? 0)];
        }

        return $out;
    }

    public function approvedMomCodes(int $groupId, int $week): array
    {
        return MeetingMinute::query()->where('ta_group_id', $groupId)->where('week_number', $week)->where('status', 'approved')
            ->orderBy('sequence_number')->get()->map(fn (MeetingMinute $m) => $m->code())->values()->all();
    }

    public function lastApprovedMeeting(int $groupId): ?DateTimeImmutable
    {
        $d = MeetingMinute::query()->where('ta_group_id', $groupId)->where('status', 'approved')->max('meeting_date');

        return $d ? new DateTimeImmutable((string) $d) : null;
    }
}
