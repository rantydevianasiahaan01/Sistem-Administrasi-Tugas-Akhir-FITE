<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Timeline\Services;

use App\Contracts\Modul1\MasterData\PeriodData;
use App\Modules\Modul1\Contracts\Configuration\StageDirectory;
use App\Modules\Modul1\Contracts\Configuration\StageRef;
use App\Modules\Modul1\Features\Timeline\Models\TimelineActivity;
use App\Shared\Spreadsheet\SpreadsheetReader;
use App\Shared\Spreadsheet\SpreadsheetWriter;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Contracts\Container\Container;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Timeline periode (FR-M01-03, UC-M01-05 s.d. UC-M01-07; T4-35).
 * - Minggu ke-1 s.d. 22 dihitung dari tanggal mulai periode (AC1); S1TE boleh minggu 0.
 * - Kegiatan TA tanpa tanggal jendela otomatis memakai jendela Normal = minggu itu (Senin–Minggu WIB).
 * - Impor .xlsx/.csv: baris valid disimpan, baris salah ditolak dengan nomor dan alasan (AC2–AC3).
 * Perubahan timeline TIDAK menaikkan versi konfigurasi dan tidak masuk snapshot (berlaku untuk
 * semua kelompok periode itu).
 */
final class TimelineService
{
    public const IMPORT_HEADERS = ['nama_kegiatan', 'tipe', 'minggu', 'tahap', 'buka_normal', 'tutup_normal', 'buka_tambahan', 'tutup_tambahan'];

    public function __construct(
        private readonly WeekCalendar $calendar,
        private readonly SpreadsheetReader $reader,
        private readonly SpreadsheetWriter $writer,
        private readonly Container $app,
    ) {}

    /**
     * @return array{weeks: list<array<string,mixed>>, activities: list<array<string,mixed>>}
     */
    public function view(PeriodData $period): array
    {
        $activities = TimelineActivity::query()
            ->where('academic_period_id', $period->id)
            // Urut tanggal buka seperti kartu Timeline di Beranda; kegiatan tanpa tanggal mengikuti nomor minggunya.
            ->orderByRaw('normal_open_at IS NULL')->orderBy('normal_open_at')->orderBy('week_number')->orderBy('id')
            ->get();

        $stages = [];
        foreach ($this->stages()?->forPeriod($period->id) ?? [] as $s) {
            $stages[$s->id] = $s->name;
        }

        $first = min(1, (int) ($activities->min('week_number') ?? 1));
        $last = max(22, (int) ($activities->max('week_number') ?? 22));

        $weeks = [];
        for ($w = $first; $w <= $last; $w++) {
            $weeks[] = [
                'week' => $w,
                'start' => $this->calendar->weekStart($period->startDate, $w)->format('Y-m-d'),
                'end' => $this->calendar->weekEnd($period->startDate, $w)->format('Y-m-d'),
            ];
        }

        return [
            'weeks' => $weeks,
            'activities' => $activities->map(fn (TimelineActivity $a) => $this->present($a, $stages))->values()->all(),
        ];
    }

    /** @param array<string, mixed> $data sudah lolos Form Request */
    public function create(PeriodData $period, array $data): TimelineActivity
    {
        $attrs = $this->attributes($period, $data);

        return TimelineActivity::query()->create($attrs + ['academic_period_id' => $period->id]);
    }

    /** @param array<string, mixed> $data */
    public function update(PeriodData $period, TimelineActivity $activity, array $data): TimelineActivity
    {
        $merged = array_merge($this->current($activity), $data);
        $activity->fill($this->attributes($period, $merged))->save();

        return $activity;
    }

    public function delete(TimelineActivity $activity): void
    {
        $activity->delete();
    }

    /** @return string path .xlsx template sementara */
    public function templatePath(): string
    {
        return $this->writer->write(
            ['Nama Kegiatan', 'Tipe', 'Minggu', 'Tahap', 'Buka Normal', 'Tutup Normal', 'Buka Tambahan', 'Tutup Tambahan'],
            [
                ['Pengumpulan Proposal', 'ta_activity', '10', 'Seminar Proposal', '2026-10-19 08:00', '2026-10-25 23:59', '2026-10-26 08:00', '2026-10-28 23:59'],
                ['Libur Natal', 'info', '19', '', '2026-12-25', '2026-12-26', '', ''],
                ['Bimbingan rutin', 'ta_activity', '3', '', '', '', '', ''],
            ],
            'Timeline',
        );
    }

    /**
     * @param  'append'|'replace'  $mode  replace = hapus kegiatan periode ini lalu isi dari file
     * @return array{imported:int, rejected: list<array{row:int, reasons:list<string>}>}
     */
    public function import(PeriodData $period, UploadedFile $file, string $mode = 'append'): array
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: 'xlsx');
        $rows = $this->reader->read($file->getRealPath(), $ext);

        $stagesByName = [];
        foreach ($this->stages()?->forPeriod($period->id) ?? [] as $s) {
            $stagesByName[mb_strtolower($s->name)] = $s->id;
        }

        $valid = [];
        $rejected = [];
        foreach ($rows as $r) {
            $v = $r['values'];
            $reasons = [];

            $name = trim($v['nama_kegiatan'] ?? '');
            $type = $this->normalizeType($v['tipe'] ?? '');
            $week = trim($v['minggu'] ?? '');
            $stageName = mb_strtolower(trim($v['tahap'] ?? ''));

            if ($name === '' || mb_strlen($name) > 150) {
                $reasons[] = 'Nama kegiatan wajib diisi (maks. 150 karakter).';
            }
            if ($type === null) {
                $reasons[] = 'Tipe harus ta_activity (Kegiatan TA) atau info.';
            }
            if (! preg_match('/^\d{1,2}$/', $week)) {
                $reasons[] = 'Minggu harus angka 0–52.';
            }
            $stageId = null;
            if ($stageName !== '') {
                $stageId = $stagesByName[$stageName] ?? null;
                if ($stageId === null) {
                    $reasons[] = 'Tahap "'.trim($v['tahap']).'" tidak ada di konfigurasi periode ini.';
                }
            }

            $times = [];
            foreach (['buka_normal' => false, 'tutup_normal' => true, 'buka_tambahan' => false, 'tutup_tambahan' => true] as $col => $isClose) {
                $raw = trim($v[$col] ?? '');
                if ($raw === '') {
                    $times[$col] = null;

                    continue;
                }
                $parsed = $this->parseDateTime($raw, $isClose);
                if ($parsed === null) {
                    $reasons[] = 'Tanggal '.str_replace('_', ' ', $col).' tidak valid (contoh: 2026-10-19 08:00).';
                }
                $times[$col] = $parsed;
            }

            if ($reasons === []) {
                try {
                    $valid[] = $this->attributes($period, [
                        'name' => $name,
                        'activity_type' => $type,
                        'week_number' => (int) $week,
                        'stage_id' => $stageId,
                        'normal_open_at' => $times['buka_normal'],
                        'normal_close_at' => $times['tutup_normal'],
                        'extra_open_at' => $times['buka_tambahan'],
                        'extra_close_at' => $times['tutup_tambahan'],
                    ]) + ['academic_period_id' => $period->id];
                } catch (ValidationException $e) {
                    $reasons = array_merge($reasons, array_merge(...array_values($e->errors())));
                }
            }

            if ($reasons !== []) {
                $rejected[] = ['row' => $r['row'], 'reasons' => array_values(array_unique($reasons))];
            }
        }

        DB::transaction(function () use ($period, $valid, $mode): void {
            if ($mode === 'replace') {
                TimelineActivity::query()->where('academic_period_id', $period->id)->delete();
            }
            $now = now();
            foreach (array_chunk($valid, 200) as $chunk) {
                TimelineActivity::query()->insert(array_map(fn ($a) => $a + ['created_at' => $now, 'updated_at' => $now], $chunk));
            }
        });

        return ['imported' => count($valid), 'rejected' => $rejected];
    }

    /**
     * Menyusun atribut tersimpan: jendela bawaan, validasi urutan tanggal dan tahap.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function attributes(PeriodData $period, array $data): array
    {
        $type = $data['activity_type'] ?? 'ta_activity';
        $week = (int) $data['week_number'];
        $toDt = fn ($v) => $v === null || $v === '' ? null
            : ($v instanceof DateTimeImmutable ? $v : new DateTimeImmutable((string) $v, new DateTimeZone(WeekCalendar::TZ)));

        $normalOpen = $toDt($data['normal_open_at'] ?? null);
        $normalClose = $toDt($data['normal_close_at'] ?? null);
        $extraOpen = $toDt($data['extra_open_at'] ?? null);
        $extraClose = $toDt($data['extra_close_at'] ?? null);

        if ($type === 'ta_activity' && $normalOpen === null && $normalClose === null) {
            $normalOpen = $this->calendar->weekStart($period->startDate, $week);
            $normalClose = $this->calendar->weekEnd($period->startDate, $week);
        }

        $errors = [];
        if ($normalOpen && $normalClose && $normalClose < $normalOpen) {
            $errors['normal_close_at'] = 'Tanggal tutup Normal tidak boleh sebelum tanggal buka.';
        }
        if (($extraOpen === null) !== ($extraClose === null)) {
            $errors['extra_open_at'] = 'Jendela Tambahan harus punya tanggal buka dan tutup.';
        } elseif ($extraOpen && $extraClose && $extraClose < $extraOpen) {
            $errors['extra_close_at'] = 'Tanggal tutup Tambahan tidak boleh sebelum tanggal buka.';
        }
        if ($extraOpen && $normalClose && $extraOpen < $normalClose) {
            $errors['extra_open_at'] = 'Jendela Tambahan dimulai setelah jendela Normal ditutup.';
        }

        $stageId = $data['stage_id'] ?? null;
        if ($stageId !== null) {
            $stage = $this->stages()?->find((int) $stageId);
            if (! $stage instanceof StageRef || $stage->periodId !== $period->id) {
                $errors['stage_id'] = 'Tahap tidak ada di konfigurasi periode ini.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $utc = fn (?DateTimeImmutable $d) => $d?->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:sP');

        return [
            'name' => trim((string) $data['name']),
            'activity_type' => $type,
            'week_number' => $week,
            'stage_id' => $stageId !== null ? (int) $stageId : null,
            'normal_open_at' => $utc($normalOpen),
            'normal_close_at' => $utc($normalClose),
            'extra_open_at' => $utc($extraOpen),
            'extra_close_at' => $utc($extraClose),
        ];
    }

    /** Excel serial (mis. 46314.33), "2026-10-19 08:00", "2026-10-19", "19/10/2026 08:00", "19/10/2026" (WIB). */
    public function parseDateTime(string $raw, bool $isClose): ?DateTimeImmutable
    {
        $tz = new DateTimeZone(WeekCalendar::TZ);

        if (is_numeric($raw) && (float) $raw > 20000 && (float) $raw < 80000) {
            $seconds = (int) round(((float) $raw - 25569) * 86400); // epoch Excel 1899-12-30
            $local = (new DateTimeImmutable('@'.$seconds))->format('Y-m-d H:i:s');
            $dt = new DateTimeImmutable($local, $tz);
            $dateOnly = floor((float) $raw) === (float) $raw;

            return $dateOnly && $isClose ? $dt->setTime(23, 59, 59) : $dt;
        }

        foreach (['Y-m-d H:i:s', 'Y-m-d H:i', 'd/m/Y H:i', 'd-m-Y H:i'] as $f) {
            $dt = DateTimeImmutable::createFromFormat('!'.$f, $raw, $tz);
            if ($dt !== false && $dt->format($f) === $raw) {
                return $dt;
            }
        }
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y'] as $f) {
            $dt = DateTimeImmutable::createFromFormat('!'.$f, $raw, $tz);
            if ($dt !== false && $dt->format($f) === $raw) {
                return $isClose ? $dt->setTime(23, 59, 59) : $dt;
            }
        }

        return null;
    }

    private function normalizeType(string $raw): ?string
    {
        return match (mb_strtolower(trim($raw))) {
            '', 'ta_activity', 'kegiatan ta', 'kegiatan', 'ta' => 'ta_activity',
            'info', 'informasi', 'tanggal penting', 'kalender' => 'info',
            default => null,
        };
    }

    /** @return array<string, mixed> */
    private function current(TimelineActivity $a): array
    {
        return [
            'name' => $a->name,
            'activity_type' => $a->activity_type,
            'week_number' => $a->week_number,
            'stage_id' => $a->stage_id,
            'normal_open_at' => $a->normal_open_at,
            'normal_close_at' => $a->normal_close_at,
            'extra_open_at' => $a->extra_open_at,
            'extra_close_at' => $a->extra_close_at,
        ];
    }

    /** @param array<int, string> $stages */
    public function present(TimelineActivity $a, array $stages = []): array
    {
        $wib = fn ($d) => $d?->setTimezone(WeekCalendar::TZ)->toIso8601String();

        return [
            'id' => $a->id,
            'name' => $a->name,
            'activity_type' => $a->activity_type,
            'week_number' => $a->week_number,
            'stage_id' => $a->stage_id,
            'stage_name' => $a->stage_id !== null ? ($stages[$a->stage_id] ?? null) : null,
            'normal_open_at' => $wib($a->normal_open_at),
            'normal_close_at' => $wib($a->normal_close_at),
            'extra_open_at' => $wib($a->extra_open_at),
            'extra_close_at' => $wib($a->extra_close_at),
        ];
    }

    private function stages(): ?StageDirectory
    {
        return $this->app->bound(StageDirectory::class) ? $this->app->make(StageDirectory::class) : null;
    }
}
