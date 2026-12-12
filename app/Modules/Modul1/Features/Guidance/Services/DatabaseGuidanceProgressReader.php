<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Guidance\Services;

use App\Contracts\Modul1\Groups\GroupSummary;
use App\Modules\Modul1\Contracts\Guidance\GuidanceProgressReader;
use App\Modules\Modul1\Contracts\Workspace\RoomActor;
use App\Modules\Modul1\Features\Guidance\Models\GuidanceForm;
use App\Modules\Modul1\Features\Guidance\Models\GuidanceSchedule;
use App\Modules\Modul1\Features\Guidance\Models\MeetingMinute;
use App\Shared\Support\RequestMemo;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

final class DatabaseGuidanceProgressReader implements GuidanceProgressReader
{
    public function __construct(
        private readonly GuidanceProgressService $progress,
        private readonly GuidanceFormService $forms,
        private readonly RequestMemo $memo,
        private readonly ScheduleService $schedules,
        private readonly MeetingMinuteService $moms,
    ) {}

    public function groupProgress(GroupSummary $group): array
    {
        return $this->progress->forGroup($group);
    }

    public function nextSession(int $groupId): ?array
    {
        $s = GuidanceSchedule::query()->where('ta_group_id', $groupId)->where('status', 'confirmed')
            ->where('scheduled_at', '>=', now())->orderBy('scheduled_at')->first();

        return $s === null ? null : [
            'scheduled_at' => $s->scheduled_at,
            'mode' => $s->mode === 'online' ? 'Daring' : 'Luring',
            'location' => (string) $s->location_or_link,
            'agenda' => (string) $s->agenda,
        ];
    }

    public function pendingFor(RoomActor $actor): int
    {
        return $this->schedules->pendingFor($actor) + $this->moms->pendingFor($actor);
    }

    public function validCount(int $groupId, int $studentId): int
    {
        return $this->progress->validCount($groupId, $studentId);
    }

    public function validCountSince(int $groupId, int $studentId, ?DateTimeImmutable $since): int
    {
        if ($since === null) {
            return $this->validCount($groupId, $studentId);
        }

        return DB::table('minutes_of_meetings as m')->join('mom_attendances as a', 'a.mom_id', '=', 'm.id')
            ->where('m.ta_group_id', $groupId)->where('m.status', 'approved')
            ->where('a.participant_type', 'member')->where('a.attendance_status', 'present')->where('a.user_id', $studentId)
            ->where('m.meeting_date', '>', $since->setTimezone(new \DateTimeZone('Asia/Jakarta'))->format('Y-m-d'))
            ->count();
    }

    public function formApproved(int $groupId, int $studentId, string $phase): bool
    {
        return $this->forms->approvedFor($groupId, $studentId, $phase);
    }

    public function coordinatorQueue(array $groupIds): array
    {
        $forms = GuidanceForm::query()->whereIn('ta_group_id', $groupIds)->where('status', 'pending')
            ->selectRaw('ta_group_id, count(*) as n')->groupBy('ta_group_id')->pluck('n', 'ta_group_id');
        $moms = MeetingMinute::query()->whereIn('ta_group_id', $groupIds)->whereIn('status', ['approved', 'pending', 'pending_coordinator'])
            ->selectRaw('ta_group_id, status, count(*) as n')->groupBy('ta_group_id', 'status')->get()
            ->groupBy('ta_group_id');
        $out = [];
        foreach ($groupIds as $id) {
            $perStatus = $moms->get($id, collect())->pluck('n', 'status');
            $out[$id] = [
                'forms_pending' => (int) ($forms[$id] ?? 0),
                'moms_approved' => (int) ($perStatus['approved'] ?? 0),
                'moms_pending' => (int) ($perStatus['pending'] ?? 0),
                'moms_waiting' => (int) ($perStatus['pending_coordinator'] ?? 0),
            ];
        }

        return $out;
    }

    public function approvedMomCodes(int $groupId, int $week): array
    {
        // Semua MoM disetujui kelompok sekali per request, lalu dipilah per minggu (halaman LA memanggil per minggu).
        $byWeek = $this->memo->remember("guidance.codes.$groupId", fn () => MeetingMinute::query()
            ->where('ta_group_id', $groupId)->where('status', 'approved')->orderBy('sequence_number')->get()
            ->groupBy('week_number')->map(fn ($ms) => $ms->map(fn (MeetingMinute $m) => $m->code())->values()->all())->all());

        return $byWeek[$week] ?? [];
    }

    public function lastApprovedMeeting(int $groupId): ?DateTimeImmutable
    {
        $d = $this->memo->perGroup('guidance.last', $groupId, fn (array $ids) => MeetingMinute::query()
            ->whereIn('ta_group_id', $ids)->where('status', 'approved')
            ->groupBy('ta_group_id')->selectRaw('ta_group_id, max(meeting_date) as d')->pluck('d', 'ta_group_id')->all());

        return $d ? new DateTimeImmutable((string) $d) : null;
    }
}
