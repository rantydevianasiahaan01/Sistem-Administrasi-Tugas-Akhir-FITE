<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Monitoring\Services;

use App\Contracts\Modul1\Configuration\ConfigurationReader;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Modules\Modul1\Contracts\Grouping\GroupReader;
use App\Modules\Modul1\Contracts\Guidance\GuidanceProgressReader;
use App\Modules\Modul1\Contracts\Monitoring\GroupActivityReader;
use App\Modules\Modul1\Contracts\WeeklyReports\WeeklyReportReader;
use Carbon\CarbonImmutable;
use Throwable;

/**
 * Kelompok tidak aktif (FR-M04-08): tidak ada MoM disetujui maupun LA selama N minggu (parameter prodi
 * `inactive_weeks_n`, bawaan 2). Peringatan setelah 1 minggu tanpa aktivitas.
 */
final class InactivityService implements GroupActivityReader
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

    /** Tenggat LA mingguan prodi (parameter `la_deadline`), untuk ditampilkan di Pemantauan. @return array{day:string, time:string} */
    public function laDeadline(int $groupId): array
    {
        try {
            $p = $this->config->snapshotForGroup($groupId)->parameters['la_deadline'] ?? [];
        } catch (Throwable) {
            $p = [];
        }

        return [
            'day' => in_array($p['day'] ?? null, ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'], true) ? $p['day'] : 'fri',
            'time' => preg_match('/^\d{2}:\d{2}$/', (string) ($p['time'] ?? '')) ? (string) $p['time'] : '23:59',
        ];
    }

    /** Status ringkas untuk Beranda Koordinator (kontrak GroupActivityReader). */
    public function activity(GroupSummary $group): array
    {
        $e = $this->evaluate($group, ringkas: true);

        return ['status' => $e['status'], 'weeks' => $e['weeks']];
    }

    /** @return array{status:string, weeks:int, last_mom:?CarbonImmutable, last_la:?CarbonImmutable, missing:list<int>, valid_min:int} */
    public function evaluate(GroupSummary $group, bool $ringkas = false): array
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
        if ($ringkas) {
            return ['status' => $status, 'weeks' => $weeks, 'last_mom' => $lastMom, 'last_la' => $lastLa, 'missing' => [], 'valid_min' => 0];
        }
        $valid = $group->members === [] ? 0 : min(array_map(fn ($m) => $this->guidance->validCount($group->id, $m->studentId), $group->members));

        return ['status' => $status, 'weeks' => $weeks, 'last_mom' => $lastMom, 'last_la' => $lastLa,
            'missing' => $group->supervisorsPublished ? $this->reports->missingWeeks($group) : [], 'valid_min' => $valid];
    }
}
