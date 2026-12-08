<?php

/*
 * Server lokal cepat untuk pengembangan (Windows, macOS, Linux):  composer run serve   atau   php scripts/serve.php
 *
 * Kenapa: `php artisan serve` memakai PHP mode CLI yang OPcache-nya mati secara bawaan, sehingga sekitar 1.500 berkas
 * Laravel diterjemahkan ulang di SETIAP klik (sangat terasa di Windows). Skrip ini menjalankan server bawaan PHP
 * dengan OPcache + realpath cache aktif lewat parameter -d, tanpa perlu mengubah php.ini di setiap laptop.
 * Perubahan kode tetap langsung terlihat (opcache.revalidate_freq=0).
 *
 * Opsi:  --port=8000  --host=127.0.0.1  --vite (biarkan Vite dev server / public/hot dipakai)
 */

declare(strict_types=1);

$root = dirname(__DIR__);
chdir($root);

$opt = getopt('', ['port::', 'host::', 'vite']);
$host = (string) ($opt['host'] ?? '127.0.0.1');
$port = (string) ($opt['port'] ?? '8000');
$pakaiVite = isset($opt['vite']);
$php = PHP_BINARY;

$tulis = static fn (string $s) => fwrite(STDOUT, $s.PHP_EOL);

// 1. OPcache: PHP 8.5 sudah membawanya; PHP 8.4 di Windows perlu dimuat sebagai zend_extension.
$flags = [
    'opcache.enable=1',
    'opcache.enable_cli=1',
    'opcache.validate_timestamps=1',
    'opcache.revalidate_freq=0',
    'opcache.memory_consumption=256',
    'opcache.interned_strings_buffer=32',
    'opcache.max_accelerated_files=30000',
    'realpath_cache_size=4096K',
    'realpath_cache_ttl=600',
    'memory_limit=512M',
    'upload_max_filesize=20M',
    'post_max_size=25M',
];
$opcache = extension_loaded('Zend OPcache');
if (! $opcache) {
    $dir = (string) ini_get('extension_dir');
    if (! preg_match('/^([a-zA-Z]:|\/)/', $dir)) {
        $dir = dirname($php).DIRECTORY_SEPARATOR.$dir; // "ext" relatif terhadap folder php.exe
    }
    foreach (['php_opcache.dll', 'opcache.so'] as $berkas) {
        if (is_file($dir.DIRECTORY_SEPARATOR.$berkas)) {
            array_unshift($flags, 'zend_extension=opcache');
            $opcache = true;
            break;
        }
    }
}

// 2. Aset: pakai hasil build (cepat). public/hot membuat Laravel memuat aset dari Vite dev server.
$hot = $root.'/public/hot';
if (! $pakaiVite && is_file($hot)) {
    @unlink($hot);
    $tulis('- public/hot dihapus: aset dimuat dari hasil build (jalankan dengan --vite bila sedang mengubah CSS/JS).');
}
// Setelah git pull: paket npm baru -> npm install; CSS/JS/Blade berubah -> npm run build (Tailwind memindai Blade).
$jalankan = static function (string $perintah) use ($tulis): void {
    passthru($perintah, $kode);
    if ($kode !== 0) {
        $tulis("  \"$perintah\" gagal. Perbaiki galatnya lalu ulangi.");
        exit(1);
    }
};
$lock = $root.'/package-lock.json';
$terpasang = $root.'/node_modules/.package-lock.json';
if (is_file($lock) && (! is_file($terpasang) || filemtime($lock) > filemtime($terpasang))) {
    $tulis('- Paket npm berubah, menjalankan npm install ...');
    $jalankan('npm install');
}
if (! $pakaiVite) {
    $manifest = $root.'/public/build/manifest.json';
    $waktuBuild = is_file($manifest) ? filemtime($manifest) : 0;
    $terbaru = 0;
    foreach (['resources', 'app/Modules', 'package.json', 'vite.config.js'] as $jalur) {
        $p = $root.'/'.$jalur;
        if (is_file($p)) {
            $terbaru = max($terbaru, filemtime($p));

            continue;
        }
        if (! is_dir($p)) {
            continue;
        }
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($p, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            $n = $f->getFilename();
            if (str_ends_with($n, '.blade.php') || str_ends_with($n, '.css') || str_ends_with($n, '.js')) {
                $terbaru = max($terbaru, $f->getMTime());
            }
        }
    }
    if ($terbaru > $waktuBuild) {
        $tulis($waktuBuild === 0 ? '- Hasil build belum ada, menjalankan npm run build ...' : '- Tampilan/CSS/JS berubah sejak build terakhir, menjalankan npm run build ...');
        $jalankan('npm run build');
    }
}

// 3. Bersihkan cache lama lalu siapkan cache tampilan (Blade) sekali di awal.
passthru(escapeshellarg($php).' artisan optimize:clear --ansi');
passthru(escapeshellarg($php).' artisan view:cache --ansi');

$args = '';
foreach ($flags as $f) {
    $args .= ' -d '.escapeshellarg($f);
}
// Router Laravel memakai folder kerja sebagai folder public (sama seperti `php artisan serve`).
$router = $root.'/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php';

$tulis('');
$tulis("Server cepat berjalan di http://$host:$port  (OPcache: ".($opcache ? 'aktif' : 'TIDAK tersedia, lihat docs/PERFORMA-LOKAL.md').')');
$tulis('Tekan Ctrl+C untuk berhenti.');
$tulis('');

chdir($root.'/public');
passthru(escapeshellarg($php).$args.' -S '.escapeshellarg("$host:$port").' '.escapeshellarg($router), $kode);
exit($kode);
