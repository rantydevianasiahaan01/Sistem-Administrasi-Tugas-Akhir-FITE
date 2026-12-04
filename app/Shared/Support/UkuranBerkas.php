<?php

declare(strict_types=1);

namespace App\Shared\Support;

/**
 * Ukuran berkas untuk tampilan, format Indonesia ("1,2 MB"). Tidak memakai Number::fileSize
 * karena itu butuh ekstensi intl yang tidak wajib terpasang.
 */
final class UkuranBerkas
{
    public static function format(?int $bytes): string
    {
        if ($bytes === null || $bytes < 0) {
            return '-';
        }
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        $value = (float) $bytes;
        while ($value >= 1024 && $i < count($units) - 1) {
            $value /= 1024;
            $i++;
        }

        return ($i === 0 ? (string) $bytes : number_format($value, 1, ',', '.')).' '.$units[$i];
    }
}
