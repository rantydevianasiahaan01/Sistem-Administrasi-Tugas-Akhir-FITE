<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Timeline\Services;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Pemetaan minggu ke-N → tanggal (ERD: tanggal = start_date periode + (N-1) minggu;
 * S1TE boleh minggu 0 = satu minggu sebelum start_date). Tanpa tabel minggu.
 * Jendela bawaan sebuah minggu: Senin–Minggu menurut tanggal mulai, 00.00–23.59.59 WIB.
 */
final class WeekCalendar
{
    public const TZ = 'Asia/Jakarta';

    public function weekStart(DateTimeImmutable $periodStart, int $week): DateTimeImmutable
    {
        $start = new DateTimeImmutable($periodStart->format('Y-m-d').' 00:00:00', new DateTimeZone(self::TZ));
        $days = ($week - 1) * 7;

        return $start->modify(($days >= 0 ? '+' : '').$days.' days');
    }

    public function weekEnd(DateTimeImmutable $periodStart, int $week): DateTimeImmutable
    {
        return $this->weekStart($periodStart, $week)->modify('+6 days')->setTime(23, 59, 59);
    }

    /** Minggu ke berapa sebuah waktu jatuh (bisa 0 atau negatif bila sebelum periode). */
    public function weekOf(DateTimeImmutable $periodStart, DateTimeImmutable $at): int
    {
        $start = $this->weekStart($periodStart, 1);
        $local = $at->setTimezone(new DateTimeZone(self::TZ));
        $days = (int) floor(($local->getTimestamp() - $start->getTimestamp()) / 86400);

        return intdiv($days - ($days < 0 ? 6 : 0), 7) + 1;
    }
}
