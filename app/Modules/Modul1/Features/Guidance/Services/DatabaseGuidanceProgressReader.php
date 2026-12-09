<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Guidance\Services;

use App\Modules\Modul1\Contracts\Guidance\GuidanceProgressReader;
use App\Modules\Modul1\Features\Guidance\Models\GuidanceForm;
use App\Modules\Modul1\Features\Guidance\Models\MeetingMinute;
use App\Shared\Support\RequestMemo;
use DateTimeImmutable;

final class DatabaseGuidanceProgressReader implements GuidanceProgressReader
{
    public function __construct(
        private readonly GuidanceProgressService $progress,
        private readonly GuidanceFormService $forms,
        private readonly RequestMemo $memo,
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
        $moms = MeetingMinute::query()->whereIn('ta_group_id', $groupIds)->whereIn('status', ['approved', 'pending'])
            ->selectRaw('ta_group_id, status, count(*) as n')->groupBy('ta_group_id', 'status')->get()
            ->groupBy('ta_group_id');
        $out = [];
        foreach ($groupIds as $id) {
            $perStatus = $moms->get($id, collect())->pluck('n', 'status');
            $out[$id] = [
                'forms_pending' => (int) ($forms[$id] ?? 0),
                'moms_approved' => (int) ($perStatus['approved'] ?? 0),
                'moms_pending' => (int) ($perStatus['pending'] ?? 0),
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
