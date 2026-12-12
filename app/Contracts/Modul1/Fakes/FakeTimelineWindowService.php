<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Fakes;

use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Timeline\ActivityWindow;
use App\Contracts\Modul1\Timeline\TimelineWindowService;
use App\Contracts\Modul1\Timeline\WindowClosedException;
use App\Contracts\Modul1\Timeline\WindowPhase;
use DateTimeImmutable;

/**
 * Jendela per tahap, sama untuk semua kelompok (seperti WindowService asli).
 * Tanggal ditambatkan ke hari ini (SampleData::windowDates): pada waktu sekarang
 * tahap 1 fase Normal, tahap 2 fase Extra. Normal dan Extra dianggap terbuka;
 * $at di luar keduanya memberi WindowClosedException.
 */
final class FakeTimelineWindowService implements TimelineWindowService
{
    public function windowForStage(int $groupId, int $stageId, ?DateTimeImmutable $at = null): ActivityWindow
    {
        foreach ($this->activities($groupId, $stageId, $at) as $window) {
            if ($window->activityType === 'ta_activity') {
                return $window;
            }
        }

        throw new ResourceNotFoundException("Tahap $stageId tidak punya kegiatan di timeline.");
    }

    public function activitiesForStage(int $groupId, int $stageId): array
    {
        return array_values(array_filter(
            $this->activities($groupId, $stageId, null),
            static fn (ActivityWindow $w): bool => $w->activityType === 'ta_activity',
        ));
    }

    public function isOpen(int $groupId, int $stageId, ?DateTimeImmutable $at = null): bool
    {
        $phase = $this->windowForStage($groupId, $stageId, $at)->phase;

        return $phase === WindowPhase::Normal || $phase === WindowPhase::Extra;
    }

    public function assertOpen(int $groupId, int $stageId, ?DateTimeImmutable $at = null): void
    {
        $window = $this->windowForStage($groupId, $stageId, $at);

        if ($window->phase !== WindowPhase::Normal && $window->phase !== WindowPhase::Extra) {
            throw new WindowClosedException($window, "Jendela kegiatan \"{$window->name}\" sedang tutup.");
        }
    }

    public function between(int $periodId, DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        if ($periodId !== SampleData::PERIOD_ID) {
            return [];
        }

        $result = [];
        foreach (array_keys(SampleData::ACTIVITIES) as $stageId) {
            foreach ($this->activities(1, $stageId, null) as $w) {
                $normal = $w->normalOpenAt <= $to && $w->normalCloseAt >= $from;
                $extra = $w->extraOpenAt !== null && $w->extraOpenAt <= $to && $w->extraCloseAt >= $from;
                if ($normal || $extra) {
                    $result[] = $w;
                }
            }
        }

        return $result;
    }

    /** @return list<ActivityWindow> */
    private function activities(int $groupId, int $stageId, ?DateTimeImmutable $at): array
    {
        if (SampleData::group($groupId) === null) {
            throw ResourceNotFoundException::for('Kelompok', $groupId);
        }
        if (! isset(SampleData::ACTIVITIES[$stageId])) {
            throw new ResourceNotFoundException("Tahap $stageId tidak punya kegiatan di timeline.");
        }

        $at ??= new DateTimeImmutable;
        $d = SampleData::windowDates($stageId);
        $phase = self::phaseAt($d, $at);

        return array_map(
            static fn (array $a): ActivityWindow => new ActivityWindow(
                activityId: $a[0],
                name: $a[1],
                activityType: $a[2],
                stageId: $stageId,
                weekNumber: $a[3],
                normalOpenAt: $d['normalOpen'],
                normalCloseAt: $d['normalClose'],
                extraOpenAt: $d['extraOpen'],
                extraCloseAt: $d['extraClose'],
                phase: $phase,
            ),
            SampleData::ACTIVITIES[$stageId],
        );
    }

    /** @param array{normalOpen: DateTimeImmutable, normalClose: DateTimeImmutable, extraOpen: ?DateTimeImmutable, extraClose: ?DateTimeImmutable} $d */
    private static function phaseAt(array $d, DateTimeImmutable $at): WindowPhase
    {
        if ($at < $d['normalOpen']) {
            return WindowPhase::NotOpen;
        }
        if ($at <= $d['normalClose']) {
            return WindowPhase::Normal;
        }
        if ($d['extraOpen'] !== null && $at >= $d['extraOpen'] && $at <= $d['extraClose']) {
            return WindowPhase::Extra;
        }

        return WindowPhase::Closed;
    }
}
