<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Timeline\Services;

use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Modules\Modul1\Contracts\Timeline\StageSchedule;
use App\Modules\Modul1\Features\Timeline\Models\TimelineActivity;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

/**
 * Jadwal tahap dari kartu Tahapan TA (12 Des 2026). Kegiatan utama tahap = kegiatan `ta_activity`
 * pertama pada tahap itu (sama dengan WindowService::windowForStage), jadi Timeline Kegiatan,
 * Timeline Beranda, dan buka-tutup unggahan ikut berubah.
 */
final class StageScheduleService implements StageSchedule
{
    public function __construct(
        private readonly TimelineService $timeline,
        private readonly WeekCalendar $calendar,
        private readonly PeriodReader $periods,
    ) {}

    public function windows(int $periodId, array $stageIds): array
    {
        $tz = new DateTimeZone(WeekCalendar::TZ);
        $out = [];
        foreach ($this->utama($periodId)->whereIn('stage_id', $stageIds)->get() as $a) {
            $out[(int) $a->stage_id] ??= [
                'open' => $a->normal_open_at?->setTimezone($tz)->format('Y-m-d'),
                'close' => $a->normal_close_at?->setTimezone($tz)->format('Y-m-d'),
            ];
        }

        return $out;
    }

    public function schedule(int $periodId, int $stageId, string $name, ?string $open, ?string $close): void
    {
        $open = $open ?: null;
        $close = $close ?: null;
        $activity = $this->utama($periodId)->where('stage_id', $stageId)->first();
        if ($open === null && $close === null) {
            $activity?->delete();

            return;
        }
        if ($open === null) {
            throw ValidationException::withMessages(['open' => 'Tanggal buka wajib diisi bila tanggal tutup diisi.']);
        }
        if ($close !== null && $close < $open) {
            throw ValidationException::withMessages(['close' => 'Tanggal tutup tidak boleh sebelum tanggal buka.']);
        }
        $period = $this->periods->find($periodId);
        if ($period === null) {
            return;
        }
        $tz = new DateTimeZone(WeekCalendar::TZ);
        $minggu = max(0, min(52, $this->calendar->weekOf($period->startDate, new DateTimeImmutable($open.' 00:00:00', $tz))));
        $lama = fn ($d) => $d?->setTimezone($tz);
        // Jam lama dipertahankan bila tanggalnya tidak berubah.
        $waktu = function (?string $tgl, ?DateTimeImmutable $asli, bool $tutup) {
            if ($tgl === null) {
                return null;
            }

            return $asli !== null && $asli->format('Y-m-d') === $tgl ? $asli->format('Y-m-d H:i:s') : $tgl.($tutup ? ' 23:59:59' : ' 00:00:00');
        };
        $data = [
            'activity_type' => 'ta_activity',
            'week_number' => $minggu,
            'stage_id' => $stageId,
            'normal_open_at' => $waktu($open, $lama($activity?->normal_open_at), false),
            'normal_close_at' => $waktu($close, $lama($activity?->normal_close_at), true)
                ?? $this->calendar->weekEnd($period->startDate, max(1, $minggu))->format('Y-m-d H:i:s'),
        ];
        try {
            if ($activity === null) {
                $this->timeline->create($period, $data + ['name' => $name]);
            } else {
                $this->timeline->update($period, $activity, $data);
            }
        } catch (ValidationException $e) {
            $pesan = (string) collect($e->errors())->flatten()->first();
            throw ValidationException::withMessages([str_contains($pesan, 'tutup') ? 'close' : 'open' => $pesan]);
        }
    }

    public function forgetStage(int $stageId): void
    {
        TimelineActivity::query()->where('stage_id', $stageId)->delete();
    }

    /** @return Builder<TimelineActivity> */
    private function utama(int $periodId): Builder
    {
        return TimelineActivity::query()->where('academic_period_id', $periodId)->where('activity_type', 'ta_activity')
            ->whereNotNull('stage_id')->orderBy('week_number')->orderBy('normal_open_at')->orderBy('id');
    }
}
