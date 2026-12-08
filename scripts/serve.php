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
use App\Shared\Support\ServerLokal;

$root = dirname(__DIR__);
chdir($root);

$opt = getopt('', ['port::', 'host::', 'vite']);
$host = (string) ($opt['host'] ?? '127.0.0.1');
$port = (string) ($opt['port'] ?? '8000');
$pakaiVite = isset($opt['vite']);
$php = PHP_BINARY;

$tulis = static fn (string $s) => fwrite(STDOUT, $s.PHP_EOL);

// 1. OPcache, realpath cache, Xdebug mati (pengaturan sama dengan `php artisan serve`, lihat ServerLokal).
require $root.'/app/Shared/Support/ServerLokal.php';
$flags = ServerLokal::flagPhp();
$opcache = ServerLokal::opcacheTersedia();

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

// 3. Autoloader Composer dioptimalkan (peta kelas): tanpa ini setiap kelas dicari dengan file_exists, ratusan kali
//    per klik (lambat di Windows). Kelas baru tetap ditemukan lewat PSR-4. Dilewati bila composer tidak ditemukan.
$composer = getenv('COMPOSER_BINARY') ? escapeshellarg($php).' '.escapeshellarg((string) getenv('COMPOSER_BINARY')) : 'composer';
$tulis('- Mengoptimalkan autoloader Composer (beberapa detik) ...');
exec($composer.' dump-autoload --optimize --no-scripts --no-interaction --quiet 2>&1', $_, $kodeComposer);
$tulis($kodeComposer === 0 ? '- Autoloader Composer dioptimalkan.' : '- composer tidak ditemukan, autoloader tidak dioptimalkan (tidak apa-apa).');

// 4. Bersihkan cache lama lalu siapkan cache tampilan (Blade) sekali di awal.
$tulis('- Menyiapkan cache aplikasi ...');
passthru(escapeshellarg($php).' artisan optimize:clear --ansi');
passthru(escapeshellarg($php).' artisan view:cache --ansi');

$args = '';
foreach ($flags as $f) {
    $args .= ' -d '.escapeshellarg($f);
}
// Router memakai folder kerja sebagai folder public (sama seperti `php artisan serve`).
$router = $root.'/scripts/router.php';

$tulis('');
$tulis("Server cepat berjalan di http://$host:$port  (OPcache: ".($opcache ? 'aktif' : 'TIDAK tersedia, lihat docs/PERFORMA-LOKAL.md').')');
$tulis('Tekan Ctrl+C untuk berhenti.');
$tulis('');

// Baris waktu per permintaan di terminal (App\Shared\Http\Middleware\WaktuPermintaanLokal).
putenv('FITE_LOG_WAKTU=1');
$tulis('Setiap klik dicatat di bawah: hijau < 400 ms, kuning < 1 detik, merah >= 1 detik.');
$tulis('');

chdir($root.'/public');
passthru(escapeshellarg($php).$args.' -q -S '.escapeshellarg("$host:$port").' '.escapeshellarg($router), $kode);
exit($kode);
