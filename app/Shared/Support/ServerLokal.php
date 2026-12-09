<?php

declare(strict_types=1);

namespace App\Shared\Support;

/**
 * Pengaturan PHP untuk server pengembangan lokal (`php -S`), dipakai bersama oleh scripts/serve.php
 * (`composer run serve`, scripts/dev.ps1) dan `php artisan serve` (App\Shared\Console\ServeCommand).
 *
 * Sengaja tanpa dependensi Laravel: scripts/serve.php memuatnya dengan require sebelum aplikasi dibangun.
 *
 * Kenapa perlu: PHP mode CLI mematikan OPcache secara bawaan, sehingga sekitar 1.100 berkas Laravel
 * diterjemahkan ulang pada SETIAP klik. Di Windows hal ini (ditambah pemindaian antivirus per berkas)
 * membuat perpindahan halaman terasa berat walau berjalan di localhost.
 */
final class ServerLokal
{
    /**
     * Parameter -d untuk php -S.
     *
     * @return list<string>
     */
    public static function flagPhp(bool $pantauKode = true): array
    {
        $flags = [
            'opcache.enable=1',
            'opcache.enable_cli=1',
            // Mode cepat (composer run serve, 9 Des 2026): OPcache tidak memeriksa ulang ~1.100 berkas PHP di setiap
            // klik. Di Windows setiap pemeriksaan berkas ikut dipindai antivirus, sehingga satu klik bisa
            // menghabiskan ratusan milidetik hanya untuk itu. Perubahan kode terlihat setelah server dijalankan ulang.
            // Mode pantau (php artisan serve, atau composer run serve -- --pantau): diperiksa paling sering tiap 1 detik.
            'opcache.validate_timestamps='.($pantauKode ? '1' : '0'),
            'opcache.revalidate_freq=1',
            'opcache.memory_consumption=256',
            'opcache.interned_strings_buffer=32',
            'opcache.max_accelerated_files=30000',
            'realpath_cache_size=4096K',
            'realpath_cache_ttl=600',
            // Xdebug (bila terpasang) memperlambat 2-5x; aktifkan sendiri bila sedang men-debug.
            'xdebug.mode=off',
            'memory_limit=512M',
            'upload_max_filesize=20M',
            'post_max_size=25M',
        ];

        if (! extension_loaded('Zend OPcache') && self::berkasOpcache() !== null) {
            array_unshift($flags, 'zend_extension=opcache'); // PHP 8.4 di Windows: OPcache harus dimuat dulu
        }

        return $flags;
    }

    /**
     * Server lokal berjalan dalam mode cepat: php -S dengan OPcache yang tidak memeriksa ulang berkas.
     * Dipakai AppServiceProvider untuk juga melewati pemeriksaan tanggal berkas Blade (2 pemeriksaan berkas per
     * tampilan, ratusan per klik). Di PHP-FPM produksi dan saat pengujian selalu false.
     */
    public static function modeCepat(): bool
    {
        return PHP_SAPI === 'cli-server' && extension_loaded('Zend OPcache')
            && (bool) ini_get('opcache.enable') && ! (bool) ini_get('opcache.validate_timestamps');
    }

    /** OPcache tersedia (sudah dimuat, atau berkasnya ada di folder ekstensi PHP). */
    public static function opcacheTersedia(): bool
    {
        return extension_loaded('Zend OPcache') || self::berkasOpcache() !== null;
    }

    private static function berkasOpcache(): ?string
    {
        $dir = (string) ini_get('extension_dir');
        if (! preg_match('/^([a-zA-Z]:|\/)/', $dir)) {
            $dir = dirname(PHP_BINARY).DIRECTORY_SEPARATOR.$dir; // "ext" relatif terhadap folder php.exe
        }
        foreach (['php_opcache.dll', 'opcache.so'] as $berkas) {
            if (is_file($dir.DIRECTORY_SEPARATOR.$berkas)) {
                return $dir.DIRECTORY_SEPARATOR.$berkas;
            }
        }

        return null;
    }
}
