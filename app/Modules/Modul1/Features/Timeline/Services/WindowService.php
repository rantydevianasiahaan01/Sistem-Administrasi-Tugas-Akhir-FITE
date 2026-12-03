<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Timeline\Services;

use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Timeline\ActivityWindow;
use App\Contracts\Modul1\Timeline\TimelineWindowService;
use App\Contracts\Modul1\Timeline\WindowClosedException;
use App\Contracts\Modul1\Timeline\WindowPhase;
use App\Modules\Modul1\Contracts\Grouping\GroupConfigSource;
use App\Modules\Modul1\Features\Timeline\Models\TimelineActivity;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Implementasi kontrak publik TimelineWindowService (Kontrak v1.0 §3) — dipakai Modul 2
 * (pengumpulan, pendaftaran sidang, batas nilai AB pemakai jendela Tambahan).
 *
 * Fase pada waktu `at`:
 *   sebelum buka Normal → NotOpen; dalam Normal → Normal; dalam Tambahan → Extra; selain itu → Closed.
 * Bila satu tahap punya beberapa kegiatan, dipilih kegiatan yang jendelanya memuat `at`;
 * bila tidak ada, kegiatan berikutnya yang akan buka; bila tidak ada juga, kegiatan terakhir.
 */
final class WindowService implements TimelineWindowService
{
    public function __construct(private readonly GroupConfigSource $groups) {}

    public function windowForStage(int $groupId, int $stageId, ?DateTimeImmutable $at = null): ActivityWindow
    {
        $at ??= new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $windows = $this->activitiesForStage($groupId, $stageId, $at);
        if ($windows === []) {
            throw new ResourceNotFoundException('Tahap ini belum punya kegiatan di timeline periode kelompok.');
        }

        foreach ($windows as $w) {
            if ($w->phase === WindowPhase::Normal || $w->phase === WindowPhase::Extra) {
                return $w;
            }
        }
        foreach ($windows as $w) {
            if ($w->phase === WindowPhase::NotOpen) {
                return $w;
            }
        }

        return $windows[array_key_last($windows)];
    }

    /** @return list<ActivityWindow> urut minggu lalu tanggal buka */
    public function activitiesForStage(int $groupId, int $stageId, ?DateTimeImmutable $at = null): array
    {
        $ref = $this->groups->periodOf($groupId);
        if ($ref === null) {
            throw new ResourceNotFoundException('Kelompok tidak ditemukan.');
        }
        $at ??= new DateTimeImmutable('now', new DateTimeZone('UTC'));

        return TimelineActivity::query()
            ->where('academic_period_id', $ref->periodId)
            ->where('stage_id', $stageId)
            ->where('activity_type', 'ta_activity')
            ->orderBy('week_number')->orderBy('normal_open_at')->orderBy('id')
            ->get()
            ->map(fn (TimelineActivity $a) => $this->toWindow($a, $at))
            ->values()->all();
    }

    public function isOpen(int $groupId, int $stageId, ?DateTimeImmutable $at = null): bool
    {
        $phase = $this->windowForStage($groupId, $stageId, $at)->phase;

        return $phase === WindowPhase::Normal || $phase === WindowPhase::Extra;
    }

    public function assertOpen(int $groupId, int $stageId, ?DateTimeImmutable $at = null): void
    {
        $w = $this->windowForStage($groupId, $stageId, $at);
        if ($w->phase === WindowPhase::Normal || $w->phase === WindowPhase::Extra) {
            return;
        }

        $fmt = fn (?DateTimeImmutable $d) => $d?->setTimezone(new DateTimeZone(WeekCalendar::TZ))->format('d M Y H:i').' WIB';
        $range = $fmt($w->normalOpenAt).' – '.$fmt($w->normalCloseAt)
            .($w->extraOpenAt ? '; Tambahan '.$fmt($w->extraOpenAt).' – '.$fmt($w->extraCloseAt) : '');

        throw new WindowClosedException($w, $w->phase === WindowPhase::NotOpen
            ? "Jendela \"{$w->name}\" belum dibuka ($range)."
            : "Jendela \"{$w->name}\" sudah ditutup ($range).");
    }

    /** @return list<ActivityWindow> kegiatan periode yang jendelanya beririsan dengan [from, to] */
    public function between(int $periodId, DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        $f = $from->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:sP');
        $t = $to->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:sP');

        return TimelineActivity::query()
            ->where('academic_period_id', $periodId)
            ->where(function ($q) use ($f, $t) {
                $q->where(fn ($n) => $n->where('normal_open_at', '<=', $t)->where('normal_close_at', '>=', $f))
                    ->orWhere(fn ($e) => $e->where('extra_open_at', '<=', $t)->where('extra_close_at', '>=', $f));
            })
            ->orderBy('normal_open_at')->orderBy('id')
            ->get()
            ->map(fn (TimelineActivity $a) => $this->toWindow($a, $from))
            ->values()->all();
    }

    private function toWindow(TimelineActivity $a, DateTimeImmutable $at): ActivityWindow
    {
        $d = fn ($c) => $c === null ? null : DateTimeImmutable::createFromInterface($c);
        $no = $d($a->normal_open_at);
        $nc = $d($a->normal_close_at);
        $eo = $d($a->extra_open_at);
        $ec = $d($a->extra_close_at);

        $phase = match (true) {
            $no !== null && $at < $no => WindowPhase::NotOpen,
            $no !== null && $nc !== null && $at <= $nc => WindowPhase::Normal,
            $eo !== null && $ec !== null && $at >= $eo && $at <= $ec => WindowPhase::Extra,
            default => WindowPhase::Closed,
        };

        return new ActivityWindow($a->id, $a->name, $a->activity_type, $a->stage_id, $a->week_number, $no, $nc, $eo, $ec, $phase);
    }
}
