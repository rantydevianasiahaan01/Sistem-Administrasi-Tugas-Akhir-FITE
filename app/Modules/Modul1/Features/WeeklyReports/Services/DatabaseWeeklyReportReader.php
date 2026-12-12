<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\WeeklyReports\Services;

use App\Contracts\Modul1\Groups\GroupSummary;
use App\Modules\Modul1\Contracts\WeeklyReports\WeeklyReportReader;
use App\Modules\Modul1\Contracts\Workspace\RoomActor;
use App\Modules\Modul1\Features\WeeklyReports\Models\WeeklyReport;
use App\Shared\Support\RequestMemo;
use Carbon\CarbonImmutable;
use DateTimeImmutable;

final class DatabaseWeeklyReportReader implements WeeklyReportReader
{
    public function __construct(
        private readonly WeeklyReportService $reports,
        private readonly RequestMemo $memo,
    ) {}

    public function pendingFor(RoomActor $actor): int
    {
        return $this->reports->pendingFor($actor);
    }

    public function validatedCount(int $groupId, ?DateTimeImmutable $since = null): int
    {
        return WeeklyReport::query()->where('ta_group_id', $groupId)->where('status', 'approved')
            ->when($since !== null, fn ($q) => $q->where('period_start', '>', $since->setTimezone(new \DateTimeZone('Asia/Jakarta'))->format('Y-m-d')))
            ->count();
    }

    public function currentWeek(GroupSummary $group): int
    {
        return $this->reports->currentWeek($group);
    }

    public function lastSubmittedAt(int $groupId): ?DateTimeImmutable
    {
        $at = $this->memo->perGroup('la.last', $groupId, fn (array $ids) => WeeklyReport::query()
            ->whereIn('ta_group_id', $ids)->where('status', '!=', 'cancelled')
            ->groupBy('ta_group_id')->selectRaw('ta_group_id, max(submitted_at) as d')->pluck('d', 'ta_group_id')->all());

        return $at ? new DateTimeImmutable((string) $at) : null;
    }

    public function missingWeeks(GroupSummary $group): array
    {
        $done = $this->memo->perGroup('la.done', $group->id, fn (array $ids) => WeeklyReport::query()
            ->whereIn('ta_group_id', $ids)->whereIn('status', ['pending', 'pending_coordinator', 'approved'])->get(['ta_group_id', 'week_number'])
            ->groupBy('ta_group_id')->map(fn ($rs) => $rs->pluck('week_number')->map(fn ($w) => (int) $w)->all())->all(), []);
        $now = CarbonImmutable::now('Asia/Jakarta');
        $missing = [];
        for ($w = $this->reports->firstWeek($group); $w <= $this->reports->currentWeek($group); $w++) {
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
                'waiting' => $r->where('status', 'pending_coordinator')->count(),
                'without_feedback' => $r->whereIn('status', ['pending', 'pending_coordinator', 'approved'])->where('feedbacks_count', 0)->count(),
                'late' => $r->where('is_late', true)->where('status', '!=', 'cancelled')->count(),
            ];
        }

        return $out;
    }
}
