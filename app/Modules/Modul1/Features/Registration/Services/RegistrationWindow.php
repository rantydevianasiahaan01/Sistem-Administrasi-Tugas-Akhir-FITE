<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Registration\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Timeline\ActivityWindow;
use App\Contracts\Modul1\Timeline\TimelineWindowService;
use App\Contracts\Modul1\Timeline\WindowPhase;
use App\Shared\Support\TanggalWib;
use DateTimeImmutable;

/**
 * Jendela pendaftaran TA (R7, BR-38): kegiatan timeline periode yang namanya diawali
 * `config('modul1.registration.window_activity')` (bawaan "Pendaftaran"). Pendaftaran belum punya
 * kelompok/tahap, jadi dibaca lewat TimelineWindowService::between, bukan windowForStage.
 *
 * - Ada kegiatan pendaftaran: terbuka bila salah satunya di jendela Normal atau Tambahan; di luar itu
 *   409 beserta tanggal jendela.
 * - Belum ada kegiatan pendaftaran di timeline: dianggap terbuka (prodi belum membatasi waktu).
 */
final class RegistrationWindow
{
    public function __construct(private readonly TimelineWindowService $timeline) {}

    /** @return list<ActivityWindow> */
    public function activities(int $periodId, ?DateTimeImmutable $at = null): array
    {
        $at ??= new DateTimeImmutable;
        $keyword = mb_strtolower((string) config('modul1.registration.window_activity', 'Pendaftaran'));
        $all = $this->timeline->between($periodId, $at->modify('-5 years'), $at->modify('+5 years'));

        // between() menghitung fase terhadap batas bawah rentang; hitung ulang terhadap $at.
        return array_values(array_map(
            fn (ActivityWindow $w) => new ActivityWindow(
                $w->activityId, $w->name, $w->activityType, $w->stageId, $w->weekNumber,
                $w->normalOpenAt, $w->normalCloseAt, $w->extraOpenAt, $w->extraCloseAt, self::phase($w, $at),
            ),
            array_filter($all, fn (ActivityWindow $w) => str_starts_with(mb_strtolower($w->name), $keyword)),
        ));
    }

    /** @return array{configured: bool, open: bool, phase: ?string, activities: list<array<string, mixed>>} */
    public function state(int $periodId, ?DateTimeImmutable $at = null): array
    {
        $acts = $this->activities($periodId, $at);
        $open = $acts === [] || collect($acts)->contains(fn (ActivityWindow $w) => in_array($w->phase, [WindowPhase::Normal, WindowPhase::Extra], true));
        $current = collect($acts)->first(fn (ActivityWindow $w) => in_array($w->phase, [WindowPhase::Normal, WindowPhase::Extra], true));

        return [
            'configured' => $acts !== [],
            'open' => $open,
            'phase' => $current?->phase->value,
            'activities' => array_map(fn (ActivityWindow $w) => [
                'name' => $w->name,
                'phase' => $w->phase->value,
                'normal_open_at' => $w->normalOpenAt?->format(DATE_ATOM),
                'normal_close_at' => $w->normalCloseAt?->format(DATE_ATOM),
                'extra_open_at' => $w->extraOpenAt?->format(DATE_ATOM),
                'extra_close_at' => $w->extraCloseAt?->format(DATE_ATOM),
            ], $acts),
        ];
    }

    /** @throws RuleViolationException 409 bila jendela pendaftaran tidak sedang terbuka */
    public function assertOpen(int $periodId, ?DateTimeImmutable $at = null): void
    {
        $acts = $this->activities($periodId, $at);
        if ($acts === [] || collect($acts)->contains(fn (ActivityWindow $w) => in_array($w->phase, [WindowPhase::Normal, WindowPhase::Extra], true))) {
            return;
        }

        $reasons = array_map(fn (ActivityWindow $w) => new Reason(
            'window_closed',
            "{$w->name}: Normal ".TanggalWib::tanggalWaktu($w->normalOpenAt).' – '.TanggalWib::tanggalWaktu($w->normalCloseAt)
                .($w->extraOpenAt !== null ? '; Tambahan '.TanggalWib::tanggalWaktu($w->extraOpenAt).' – '.TanggalWib::tanggalWaktu($w->extraCloseAt) : ''),
        ), $acts);

        throw RuleViolationException::because($reasons, 'Jendela pendaftaran TA sedang tidak dibuka.');
    }

    private static function phase(ActivityWindow $w, DateTimeImmutable $at): WindowPhase
    {
        return match (true) {
            $w->normalOpenAt !== null && $at < $w->normalOpenAt => WindowPhase::NotOpen,
            $w->normalOpenAt !== null && $w->normalCloseAt !== null && $at <= $w->normalCloseAt => WindowPhase::Normal,
            $w->extraOpenAt !== null && $w->extraCloseAt !== null && $at >= $w->extraOpenAt && $at <= $w->extraCloseAt => WindowPhase::Extra,
            default => WindowPhase::Closed,
        };
    }
}
