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
