<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Fakes;

use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Progress\CalendarEvent;
use App\Contracts\Modul1\Progress\GroupProgress;
use App\Contracts\Modul1\Progress\GuidanceProgress;
use App\Contracts\Modul1\Progress\ProgressReader;
use DateInterval;
use DateTimeImmutable;

final class FakeProgressReader implements ProgressReader
{
    public function forStudent(int $userId): ?GroupProgress
    {
        foreach (SampleData::GROUPS as $groupId => $g) {
            if (in_array($userId, $g['members'], true)) {
                return $this->progress($groupId);
            }
        }

        return null;
    }

    public function forLecturer(int $userId): array
    {
        $lecturerRoles = [
            GroupRole::PrimarySupervisor, GroupRole::SecondarySupervisor,
            GroupRole::Examiner1, GroupRole::Examiner2,
        ];

        $result = [];
        foreach (array_keys(SampleData::GROUPS) as $groupId) {
            if (array_intersect(
                array_map(static fn (GroupRole $r): string => $r->value, SampleData::rolesIn($groupId, $userId)),
                array_map(static fn (GroupRole $r): string => $r->value, $lecturerRoles),
            ) !== []) {
                $result[] = $this->progress($groupId);
            }
        }

        return $result;
    }

    public function forCoordinator(int $studyProgramId, ?int $periodId = null, ?int $stageId = null): array
    {
        if ($studyProgramId !== SampleData::STUDY_PROGRAM_ID
            || ($periodId !== null && $periodId !== SampleData::PERIOD_ID)) {
            return [];
        }

        return array_map(fn (int $groupId): GroupProgress => $this->progress($groupId), array_keys(SampleData::GROUPS));
    }

    public function calendarFor(int $userId, DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        $events = [];

        foreach (array_keys(SampleData::GROUPS) as $groupId) {
            if (SampleData::rolesIn($groupId, $userId) === [] || $userId === SampleData::K1 || $userId === SampleData::B1) {
                continue;
            }
            $start = $from->add(new DateInterval('P1D'))->setTime(10, 0);
            if ($start <= $to) {
                $events[] = new CalendarEvent(
                    type: 'guidance',
                    title: 'Bimbingan '.SampleData::GROUPS[$groupId]['code'],
                    startsAt: $start,
                    endsAt: $start->add(new DateInterval('PT1H')),
                    groupId: $groupId,
                    routeName: 'm1.guidance.show',
                    routeParams: ['group' => $groupId],
                );
            }
        }

        foreach ((new FakeTimelineWindowService)->between(SampleData::PERIOD_ID, $from, $to) as $window) {
            $events[] = new CalendarEvent(
                type: 'timeline',
                title: $window->name,
                startsAt: $window->normalOpenAt ?? $from,
                endsAt: $window->normalCloseAt,
                groupId: null,
                routeName: 'm1.timeline.index',
            );
        }

        usort($events, static fn (CalendarEvent $a, CalendarEvent $b): int => $a->startsAt <=> $b->startsAt);

        return $events;
    }

    private function progress(int $groupId): GroupProgress
    {
        $g = SampleData::GROUPS[$groupId];
        $last = static fn (int $days): DateTimeImmutable => (new DateTimeImmutable('today'))->sub(new DateInterval("P{$days}D"));

        return new GroupProgress(
            groupId: $groupId,
            groupName: $g['name'],
            officialCode: $g['code'],
            currentTitle: $g['title'],
            roomStage: $g['room'],
            supervisorsPublished: $g['published'],
            guidance: new GuidanceProgress($g['guidance'], SampleData::GUIDANCE_MINIMUM),
            lastGuidanceAt: $g['guidance'] > 0 ? $last(3) : null,
            lastWeeklyReportAt: $g['inactive'] ? null : $last(5),
            missingWeeklyReports: $g['missing_reports'],
            isInactive: $g['inactive'],
        );
    }
}
