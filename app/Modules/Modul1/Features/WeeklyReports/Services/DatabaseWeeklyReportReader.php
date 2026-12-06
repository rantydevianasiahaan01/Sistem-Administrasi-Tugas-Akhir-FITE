<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\WeeklyReports\Services;

use App\Contracts\Modul1\Groups\GroupSummary;
use App\Modules\Modul1\Contracts\WeeklyReports\WeeklyReportReader;
use App\Modules\Modul1\Features\WeeklyReports\Models\WeeklyReport;
use Carbon\CarbonImmutable;
use DateTimeImmutable;

final class DatabaseWeeklyReportReader implements WeeklyReportReader
{
    public function __construct(private readonly WeeklyReportService $reports) {}

    public function currentWeek(GroupSummary $group): int
    {
        return $this->reports->currentWeek($group);
    }

    public function lastSubmittedAt(int $groupId): ?DateTimeImmutable
    {
        $at = WeeklyReport::query()->where('ta_group_id', $groupId)->where('status', '!=', 'cancelled')->max('submitted_at');

        return $at ? new DateTimeImmutable((string) $at) : null;
    }

    public function missingWeeks(GroupSummary $group): array
    {
        $done = WeeklyReport::query()->where('ta_group_id', $group->id)->whereIn('status', ['pending', 'approved'])->pluck('week_number')->all();
        $now = CarbonImmutable::now('Asia/Jakarta');
        $missing = [];
        for ($w = 1; $w <= $this->reports->currentWeek($group); $w++) {
            if (! in_array($w, $done, true) && $now->greaterThan($this->reports->deadline($group, $w))) {
                $missing[] = $w;
            }
        }

        return $missing;
    }

    public function coordinatorQueue(array $groupIds): array
    {
        $rows = WeeklyReport::query()->withCount('feedbacks')->whereIn('ta_group_id', $groupIds)->get()->groupBy('ta_group_id');
        $out = [];
        foreach ($groupIds as $id) {
            $r = $rows->get($id, collect());
            $out[$id] = [
                'pending' => $r->where('status', 'pending')->count(),
                'without_feedback' => $r->whereIn('status', ['pending', 'approved'])->where('feedbacks_count', 0)->count(),
                'late' => $r->where('is_late', true)->where('status', '!=', 'cancelled')->count(),
            ];
        }

        return $out;
    }
}
