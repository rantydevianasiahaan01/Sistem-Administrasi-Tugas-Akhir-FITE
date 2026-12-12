<?php

declare(strict_types=1);

namespace App\Shared\Support;

use Carbon\CarbonImmutable;

/**
 * Label tahun akademik untuk footer ("2026/2027").
 * Tahun akademik dimulai Agustus: Agustus–Desember = tahun ini/tahun depan,
 * Januari–Juli = tahun lalu/tahun ini. Hanya untuk tampilan, bukan aturan bisnis.
 */
final class TahunAkademik
{
    public static function label(?CarbonImmutable $now = null): string
    {
        $now ??= CarbonImmutable::now('Asia/Jakarta');
        $start = $now->month >= 8 ? $now->year : $now->year - 1;

        return $start.'/'.($start + 1);
    }
}
