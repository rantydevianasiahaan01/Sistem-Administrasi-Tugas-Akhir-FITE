<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Monitoring\Services;

use App\Contracts\Modul1\Configuration\ConfigurationReader;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Modules\Modul1\Contracts\Grouping\GroupReader;
use App\Modules\Modul1\Contracts\Guidance\GuidanceProgressReader;
use App\Modules\Modul1\Contracts\WeeklyReports\WeeklyReportReader;
use Carbon\CarbonImmutable;
use Throwable;

/**
 * Kelompok tidak aktif (FR-M04-08): tidak ada MoM disetujui maupun LA selama N minggu (parameter prodi
 * `inactive_weeks_n`, bawaan 2). Peringatan setelah 1 minggu tanpa aktivitas.
 */
final class InactivityService
{
    public function __construct(
        private readonly GuidanceProgressReader $guidance,
        private readonly WeeklyReportReader $reports,
        private readonly ConfigurationReader $config,
        private readonly PeriodReader $periods,
    ) {}

    public function threshold(int $groupId): int
    {
        try {
            return max(1, (int) ($this->config->snapshotForGroup($groupId)->parameters['inactive_weeks_n'] ?? 2));
        } catch (Throwable) {
            return 2;
        }
    }

    /** @return array{status:string, weeks:int, last_mom:?CarbonImmutable, last_la:?CarbonImmutable, missing:list<int>, valid_min:int} */
    public function evaluate(GroupSummary $group): array
    {
        $mom = $this->guidance->lastApprovedMeeting($group->id);
        $la = $this->reports->lastSubmittedAt($group->id);
        $lastMom = $mom ? CarbonImmutable::instance($mom) : null;
        $lastLa = $la ? CarbonImmutable::instance($la) : null;
        $last = collect([$lastMom, $lastLa])->filter()->max();
        if ($last === null) {
            // Belum ada aktivitas: hitung sejak bimbingan aktif (pembimbing dipublikasikan), bukan sejak awal periode.
            $p = $this->periods->find($group->periodId);
            $published = app(GroupReader::class)->supervisorsPublishedAt($group->id);
            $last = $published !== null ? CarbonImmutable::instance($published)
                : ($p ? CarbonImmutable::instance($p->startDate) : CarbonImmutable::now());
        }
        $weeks = intdiv(max(0, (int) $last->startOfDay()->diffInDays(CarbonImmutable::now('Asia/Jakarta')->startOfDay(), false)), 7);
        $n = $this->threshold($group->id);
        $status = ! $group->supervisorsPublished ? 'belum' : ($weeks >= $n ? 'tidak_aktif' : ($weeks >= 1 ? 'peringatan' : 'aktif'));
        $valid = $group->members === [] ? 0 : min(array_map(fn ($m) => $this->guidance->validCount($group->id, $m->studentId), $group->members));

        return ['status' => $status, 'weeks' => $weeks, 'last_mom' => $lastMom, 'last_la' => $lastLa,
            'missing' => $group->supervisorsPublished ? $this->reports->missingWeeks($group) : [], 'valid_min' => $valid];
    }
}
