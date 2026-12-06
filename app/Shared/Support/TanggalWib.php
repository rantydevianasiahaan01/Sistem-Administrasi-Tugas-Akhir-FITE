<?php

namespace App\Shared\Support;

use Carbon\Carbon;
use DateTimeInterface;

/**
 * Format tampilan tanggal dan waktu dalam WIB, bahasa Indonesia.
 * Basis data tetap menyimpan UTC; konversi hanya saat ditampilkan.
 */
final class TanggalWib
{
    private const ZONA = 'Asia/Jakarta';

    /** 14 November 2026 */
    public static function tanggal(DateTimeInterface|string|null $nilai): string
    {
        return self::format($nilai, 'j F Y');
    }

    /** 14 November 2026, 09.30 WIB */
    public static function tanggalWaktu(DateTimeInterface|string|null $nilai): string
    {
        $teks = self::format($nilai, 'j F Y, H.i');

        return $teks === '-' ? $teks : $teks.' WIB';
    }

    /** 16 Nov 2026 */
    public static function pendek(DateTimeInterface|string|null $nilai): string
    {
        return self::format($nilai, 'j M Y');
    }

    /** 20 Nov 2026 · 09.14 WIB (gaya tabel Figma K02 / M02) */
    public static function singkat(DateTimeInterface|string|null $nilai): string
    {
        $teks = self::format($nilai, 'j M Y · H.i');

        return $teks === '-' ? $teks : $teks.' WIB';
    }

    private static function format(DateTimeInterface|string|null $nilai, string $pola): string
    {
        if ($nilai === null || $nilai === '') {
            return '-';
        }

        return Carbon::parse($nilai)
            ->setTimezone(self::ZONA)
            ->locale('id')
            ->translatedFormat($pola);
    }
}
