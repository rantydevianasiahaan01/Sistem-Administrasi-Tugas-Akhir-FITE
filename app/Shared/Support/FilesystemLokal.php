<?php

declare(strict_types=1);

namespace App\Shared\Support;

use Illuminate\Filesystem\Filesystem;

/**
 * Filesystem untuk server lokal mode cepat (composer run serve, lihat ServerLokal::modeCepat()).
 *
 * Setiap komponen Blade yang dirender memeriksa berkas tampilan terkompilasinya (exists + isFile). Komponen yang
 * sama bisa dirender puluhan kali per halaman (ikon, lencana, tombol), sehingga berkas yang sama diperiksa berulang.
 * Di Windows setiap pemeriksaan ikut dipindai antivirus. Di sini hasil "ada" untuk berkas tampilan terkompilasi
 * diingat selama satu permintaan. Hasil "tidak ada" tidak diingat, jadi tampilan yang baru dikompilasi tetap terbaca.
 */
final class FilesystemLokal extends Filesystem
{
    /** @var array<string, true> */
    private array $ada = [];

    public function exists($path)
    {
        return $this->ingat($path) ?? parent::exists($path) && $this->simpan($path);
    }

    public function isFile($file)
    {
        return $this->ingat($file) ?? parent::isFile($file) && $this->simpan($file);
    }

    private function ingat(string $path): ?bool
    {
        return isset($this->ada[$path]) ? true : null;
    }

    private function simpan(string $path): bool
    {
        if (str_contains(str_replace('\\', '/', $path), '/storage/framework/views/')) {
            $this->ada[$path] = true;
        }

        return true;
    }
}
