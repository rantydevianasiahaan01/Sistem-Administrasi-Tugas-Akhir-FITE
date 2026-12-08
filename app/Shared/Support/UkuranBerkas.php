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

    /** Batas ukuran untuk teks bantuan: "10 MB" (tanpa ",0"), selain itu seperti format(). */
    public static function batas(int $bytes): string
    {
        return $bytes > 0 && $bytes % (1024 * 1024) === 0 ? ($bytes / 1024 / 1024).' MB' : self::format($bytes);
    }

    /**
     * Ukuran unggahan terbesar yang benar-benar diterima server ini (byte): nilai terkecil dari
     * upload_max_filesize, post_max_size (php.ini), dan aturan unggah sementara Livewire (bawaan 12 MB).
     *
     * Dipakai agar batas yang ditampilkan dan diperiksa di peramban sama dengan kenyataan. Di Windows,
     * php.ini bawaan hanya mengizinkan 2 MB, sehingga berkas 3 MB pada dokumen "maks. 10 MB" dulu
     * gagal diunggah tanpa penjelasan (masukan 8 Des 2026).
     */
    public static function batasServerByte(): int
    {
        $batas = [self::iniByte((string) ini_get('upload_max_filesize')), self::iniByte((string) ini_get('post_max_size'))];
        $aturan = config('livewire.temporary_file_upload.rules') ?? ['required', 'file', 'max:12288'];
        foreach ((array) $aturan as $r) {
            if (is_string($r) && preg_match('/^max:(\d+)$/', $r, $m)) {
                $batas[] = (int) $m[1] * 1024;
            }
        }
        $batas = array_filter($batas, fn (int $b) => $b > 0);

        return $batas === [] ? PHP_INT_MAX : min($batas);
    }

    /** Batas unggah efektif dalam MB (dibulatkan ke bawah, 1 desimal) untuk batas dokumen $maksMb. */
    public static function batasEfektifMb(float $maksMb): float
    {
        return min($maksMb, floor(self::batasServerByte() / 1024 / 1024 * 10) / 10);
    }

    /** "2M" / "512K" / "1G" / "0" (tanpa batas) → byte. */
    public static function iniByte(string $nilai): int
    {
        $nilai = trim($nilai);
        if ($nilai === '' || $nilai === '0' || $nilai === '-1') {
            return 0;
        }
        $angka = (float) $nilai;

        return (int) match (strtoupper(substr($nilai, -1))) {
            'G' => $angka * 1024 ** 3,
            'M' => $angka * 1024 ** 2,
            'K' => $angka * 1024,
            default => $angka,
        };
    }
}
