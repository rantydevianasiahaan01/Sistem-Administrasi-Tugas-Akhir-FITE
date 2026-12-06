<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Monitoring\Services;

use App\Contracts\Modul1\Configuration\ConfigurationReader;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Contracts\Modul1\Progress\CalendarEvent;
use App\Contracts\Modul1\Progress\GroupProgress;
use App\Contracts\Modul1\Progress\GuidanceProgress;
use App\Contracts\Modul1\Progress\ProgressReader;
use App\Contracts\Modul1\Timeline\TimelineWindowService;
use App\Modules\Modul1\Contracts\Grouping\GroupReader;
use App\Modules\Modul1\Contracts\Guidance\GuidanceProgressReader;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Throwable;

/**
 * Implementasi asli ProgressReader (pemantauan, FR-M07): kemajuan kelompok dari data asli
 * (MoM disetujui, laporan mingguan, jadwal bimbingan terkonfirmasi) untuk semua kelompok di database.
 */
final class DatabaseProgressReader implements ProgressReader
{
    private const DEFAULT_MINIMUM = 8;

    public function __construct(
        private readonly GroupAccessGate $groups,
        private readonly GroupReader $groupReader,
        private readonly ConfigurationReader $config,
        private readonly TimelineWindowService $timeline,
        private readonly GuidanceProgressReader $guidance,
    ) {}

    public function forStudent(int $userId): ?GroupProgress
    {
        foreach ($this->groups->summariesFor($userId) as $g) {
            if ($this->groups->isMember($g->id, $userId)) {
                return $this->progress($g);
            }
        }

        return null;
    }

    public function forLecturer(int $userId): array
    {
        $lecturerRoles = [GroupRole::PrimarySupervisor, GroupRole::SecondarySupervisor, GroupRole::Examiner1, GroupRole::Examiner2];

        return array_values(array_map(
            fn (GroupSummary $g) => $this->progress($g),
            array_filter($this->groups->summariesFor($userId), fn (GroupSummary $g) => array_intersect(
                array_map(fn (GroupRole $r) => $r->value, $this->groups->rolesIn($g->id, $userId)),
                array_map(fn (GroupRole $r) => $r->value, $lecturerRoles),
            ) !== []),
        ));
    }

    public function forCoordinator(int $studyProgramId, ?int $periodId = null, ?int $stageId = null): array
    {
        return array_map(
            fn (int $id) => $this->progress($this->groups->summary($id)),
            $this->groupReader->groupIdsInProgram($studyProgramId, $periodId),
        );
    }

    public function calendarFor(int $userId, DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        $summaries = $this->groups->summariesFor($userId);
        $byId = collect($summaries)->keyBy('id');
        $events = [];

        if ($byId->isNotEmpty()) {
            $rows = DB::table('guidance_schedules')
                ->whereIn('ta_group_id', $byId->keys())
                ->where('status', 'confirmed')
                ->whereBetween('scheduled_at', [$from, $to])
                ->orderBy('scheduled_at')
                ->get();
            foreach ($rows as $r) {
                $start = new DateTimeImmutable((string) $r->scheduled_at);
                $events[] = new CalendarEvent(
                    type: 'guidance',
                    title: 'Bimbingan '.$byId[$r->ta_group_id]->name,
                    startsAt: $start,
                    endsAt: $start->modify('+1 hour'),
                    groupId: (int) $r->ta_group_id,
                    routeName: Route::has('m1.groups.workspace') ? 'm1.groups.workspace' : 'm1.dashboard',
                    routeParams: Route::has('m1.groups.workspace') ? ['group' => (int) $r->ta_group_id] : [],
                );
            }
        }

        foreach (collect($summaries)->pluck('periodId')->unique() as $periodId) {
            try {
                foreach ($this->timeline->between((int) $periodId, $from, $to) as $w) {
                    $events[] = new CalendarEvent(
                        type: 'timeline',
                        title: $w->name,
                        startsAt: $w->normalOpenAt ?? $from,
                        endsAt: $w->normalCloseAt,
                        groupId: null,
                        routeName: Route::has('m1.timeline.index') ? 'm1.timeline.index' : 'm1.dashboard',
                    );
                }
            } catch (Throwable) {
                // periode tanpa timeline: lewati
            }
        }

        usort($events, fn (CalendarEvent $a, CalendarEvent $b) => $a->startsAt <=> $b->startsAt);

        return $events;
    }

    private function progress(GroupSummary $g): GroupProgress
    {
        try {
            $min = (int) ($this->config->snapshotForGroup($g->id)->parameters['min_guidance']['count'] ?? self::DEFAULT_MINIMUM);
        } catch (Throwable) {
            $min = self::DEFAULT_MINIMUM;
        }
        // Kemajuan kelompok = anggota dengan bimbingan valid paling sedikit (syarat maju berlaku per mahasiswa).
        $valid = $g->members === [] ? 0 : min(array_map(fn ($m) => $this->guidance->validCount($g->id, $m->studentId), $g->members));
        $lastGuidance = $this->guidance->lastApprovedMeeting($g->id)?->format('Y-m-d');
        $lastReport = DB::table('weekly_activity_reports')->where('ta_group_id', $g->id)->where('status', 'approved')->max('submitted_at');

        return new GroupProgress(
            groupId: $g->id,
            groupName: $g->name,
            officialCode: $g->officialCode,
            currentTitle: $g->currentTitle,
            roomStage: $g->roomStage,
            supervisorsPublished: $g->supervisorsPublished,
            guidance: new GuidanceProgress($valid, $min),
            lastGuidanceAt: $lastGuidance ? new DateTimeImmutable((string) $lastGuidance) : null,
            lastWeeklyReportAt: $lastReport ? new DateTimeImmutable((string) $lastReport) : null,
            missingWeeklyReports: 0, // dihitung fitur Laporan Mingguan (belum dibangun)
            isInactive: false,
        );
    }
}
