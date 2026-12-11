<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Guidance\Services;

use App\Contracts\Modul1\Configuration\ConfigurationReader;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Contracts\Modul1\MasterData\PeriodReader;
use Carbon\CarbonImmutable;
use Throwable;

/**
 * Minggu ke-n dihitung dari tanggal mulai periode kelompok (timeline per minggu, FR-M01-03),
 * minimum bimbingan dari snapshot konfigurasi kelompok (FR-M04-05).
 */
final class GuidanceCalendar
{
    public const DEFAULT_MINIMUM = 8;

    public const DEFAULT_SEMESTER_MINIMUM = 10;

    public function __construct(
        private readonly PeriodReader $periods,
        private readonly ConfigurationReader $config,
    ) {}

    public function periodStart(GroupSummary $group): CarbonImmutable
    {
        $p = $this->periods->find($group->periodId);

        return $p !== null ? CarbonImmutable::instance($p->startDate)->startOfDay() : CarbonImmutable::now('Asia/Jakarta')->startOfYear();
    }

    public function weekOf(GroupSummary $group, CarbonImmutable $date): int
    {
        $days = (int) $this->periodStart($group)->diffInDays($date->startOfDay(), false);

        return max(1, intdiv(max(0, $days), 7) + 1);
    }

    public function currentWeek(GroupSummary $group): int
    {
        return $this->weekOf($group, CarbonImmutable::now('Asia/Jakarta'));
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} Senin–Minggu perioda minggu ke-n */
    public function weekRange(GroupSummary $group, int $week): array
    {
        $start = $this->periodStart($group)->addDays(($week - 1) * 7);

        return [$start, $start->addDays(6)];
    }

    /** Batas minimal sesi sah dalam satu semester (prototipe v6, `min_guidance.semester`; bawaan 10). */
    public function semesterMinimum(int $groupId): int
    {
        try {
            return (int) ($this->config->snapshotForGroup($groupId)->parameters['min_guidance']['semester'] ?? self::DEFAULT_SEMESTER_MINIMUM);
        } catch (Throwable) {
            return self::DEFAULT_SEMESTER_MINIMUM;
        }
    }

    public function minimum(int $groupId): int
    {
        try {
            return (int) ($this->config->snapshotForGroup($groupId)->parameters['min_guidance']['count'] ?? self::DEFAULT_MINIMUM);
        } catch (Throwable) {
            return self::DEFAULT_MINIMUM;
        }
    }

    /** @return array<string, mixed> parameter snapshot (atau kosong) */
    public function parameters(int $groupId): array
    {
        try {
            return $this->config->snapshotForGroup($groupId)->parameters;
        } catch (Throwable) {
            return [];
        }
    }
}
