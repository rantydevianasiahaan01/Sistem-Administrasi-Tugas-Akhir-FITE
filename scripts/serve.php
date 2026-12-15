<?php

/*
 * Server lokal cepat untuk pengembangan (Windows, macOS, Linux):  composer run serve   atau   php scripts/serve.php
 *
 * Kenapa: `php artisan serve` memakai PHP mode CLI yang OPcache-nya mati secara bawaan, sehingga sekitar 1.500 berkas
 * Laravel diterjemahkan ulang di SETIAP klik (sangat terasa di Windows). Skrip ini menjalankan server bawaan PHP
 * dengan OPcache + realpath cache aktif lewat parameter -d, tanpa perlu mengubah php.ini di setiap laptop.
 * Mode cepat (bawaan, 9 Des 2026): berkas PHP dan Blade tidak diperiksa ulang di setiap klik, sesi & cache memakai
 * berkas (bukan tabel PostgreSQL). Perubahan kode terlihat setelah server dijalankan ulang (Ctrl+C, lalu jalankan lagi).
 *
 * Opsi:  --port=8001  --host=127.0.0.1  --vite (biarkan Vite dev server / public/hot dipakai)
 *        --pantau   perubahan kode langsung terlihat tanpa menjalankan ulang server (sedikit lebih lambat)
 *        --env-asli SESSION_DRIVER/CACHE_STORE/QUEUE_CONNECTION dari .env dipakai apa adanya
 *        --demo     untuk presentasi dan uji Lighthouse: APP_DEBUG=false, sehingga Livewire dan Flux memakai berkas JS
 *                   versi kecil (minified) dan pesan error rinci tidak ditampilkan
 */

declare(strict_types=1);
use App\Shared\Support\ServerLokal;

$root = dirname(__DIR__);
chdir($root);

$opt = getopt('', ['port::', 'host::', 'vite', 'pantau', 'env-asli', 'demo']);
$host = (string) ($opt['host'] ?? '127.0.0.1');
$port = $opt['port'] ?? null;
if ($port === null) {
    $envPath = $root.'/.env';
    if (is_file($envPath) && preg_match('/^\s*APP_PORT\s*=\s*"?([^"\r\n#]+)"?/m', (string) file_get_contents($envPath), $m)) {
        $port = trim($m[1]);
    }
}
$port = (string) ($port ?: '8001');
$pakaiVite = isset($opt['vite']);
$pantau = isset($opt['pantau']) || $pakaiVite;
$php = PHP_BINARY;

$tulis = static fn (string $s) => fwrite(STDOUT, $s.PHP_EOL);

// 1. OPcache, realpath cache, Xdebug mati (pengaturan sama dengan `php artisan serve`, lihat ServerLokal).
require $root.'/app/Shared/Support/ServerLokal.php';
$flags = ServerLokal::flagPhp($pantau);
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

// 3b. Sesi, cache, dan antrean memakai berkas/sinkron, bukan tabel PostgreSQL. Dengan driver database setiap klik
//     menulis ke tabel sessions dan cache (pembatas laju), dan setiap tulisan menunggu disk PostgreSQL (terasa di Windows).
//     Variabel lingkungan sungguhan diutamakan Laravel di atas isi .env, jadi .env tidak perlu diubah.
$diganti = [];
if (! isset($opt['env-asli'])) {
    $isiEnv = is_file($root.'/.env') ? (string) file_get_contents($root.'/.env') : '';
    foreach (['SESSION_DRIVER' => 'file', 'CACHE_STORE' => 'file', 'QUEUE_CONNECTION' => 'sync'] as $kunci => $nilai) {
        if (preg_match('/^'.$kunci.'=\s*"?database"?\s*$/m', $isiEnv) === 1) {
            $diganti[$kunci] = $nilai;
        }
    }
    if ($diganti !== []) {
        $tulis('- Server lokal memakai '.http_build_query($diganti, '', ', ').' (lebih ringan dari tabel database; .env tidak diubah).');
    }
}

// 3c. Mode demo (--demo): APP_DEBUG=false tanpa mengubah .env. Livewire dan Flux lalu memakai livewire.min.js dan
//     flux.min.js (±4x lebih kecil dari versi debug), sehingga halaman lebih ringan saat presentasi dan uji Lighthouse.
//     Pesan error rinci tidak tampil; jalankan tanpa --demo saat mengembangkan.
if (isset($opt['demo'])) {
    $diganti['APP_DEBUG'] = 'false';
    $tulis('- Mode demo: APP_DEBUG=false (JS Livewire dan Flux versi kecil, pesan error rinci disembunyikan).');
}

// 4. Bersihkan cache lama (termasuk peta fitur Modul 1 dari Modul1ServiceProvider) lalu siapkan cache tampilan.
$tulis('- Menyiapkan cache aplikasi ...');
@unlink($root.'/storage/framework/peta-fitur-modul1.php');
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
$tulis($pantau
    ? 'Mode pantau: perubahan kode langsung terlihat.'
    : 'Mode cepat: setelah mengubah kode atau git pull, hentikan (Ctrl+C) lalu jalankan lagi composer run serve.');
$tulis('Tekan Ctrl+C untuk berhenti.');
$tulis('');

// Pengaturan untuk proses php -S dibaca router.php dari berkas, bukan dari variabel lingkungan: di Windows variabel
// yang di-putenv() di sini tidak selalu sampai ke proses php -S, sehingga baris waktu per klik tidak pernah muncul.
//  - log: baris waktu per permintaan (App\Shared\Http\Middleware\WaktuPermintaanLokal)
//  - kueri: daftar kueri per permintaan (FITE_LOG_KUERI=1 composer run serve)
//  - env: SESSION_DRIVER/CACHE_STORE/QUEUE_CONNECTION pengganti (langkah 3b)
@mkdir($root.'/storage/framework', 0775, true);
file_put_contents($root.'/storage/framework/server-lokal.php', '<?php return '.var_export([
    'log' => true,
    'kueri' => (bool) getenv('FITE_LOG_KUERI'),
    'env' => $diganti,
], true).';'.PHP_EOL);
$tulis('Setiap klik dicatat di bawah: hijau < 400 ms, kuning < 1 detik, merah >= 1 detik.');
$tulis('');

chdir($root.'/public');
$perintah = escapeshellarg($php).$args.' -q -S '.escapeshellarg("$host:$port").' '.escapeshellarg($router);

// 5. Jalankan server, lalu panaskan OPcache sekali (lihat router.php). Bila gagal dengan cara apa pun, server
//    dijalankan seperti biasa tanpa pemanasan.
$proses = function_exists('proc_open') && $opcache
    ? @proc_open($perintah, [0 => STDIN, 1 => STDOUT, 2 => STDERR], $pipa)
    : false;
if (! is_resource($proses)) {
    passthru($perintah, $kode);
    exit($kode);
}
$siap = false;
for ($i = 0; $i < 100 && ! $siap; $i++) {
    usleep(100_000);
    $soket = @fsockopen($host, (int) $port, $errno, $errstr, 0.5);
    if ($soket !== false) {
        fclose($soket);
        $siap = true;
    }
}
if ($siap) {
    $tulis('- Memanaskan server (sekali, agar klik pertama tidak lambat). Tunggu tulisan "Server siap" ...');
    $hasil = @file_get_contents("http://$host:$port/__fite/hangatkan", false, stream_context_create(['http' => ['timeout' => 300]]));
    if (is_string($hasil) && preg_match('/^(\d+) (\d+)$/', $hasil, $m) === 1) {
        $tulis(sprintf('- Server siap: %s berkas PHP dimuat ke memori dalam %.1f detik. Silakan buka peramban.', $m[1], $m[2] / 1000));
    } else {
        $tulis('- Pemanasan dilewati. Server tetap berjalan; klik pertama di setiap halaman mungkin agak lambat.');
    }
    $tulis('');
}
$status = proc_get_status($proses);
if (! $status['running']) {
    $tulis('- Server berhenti saat pemanasan; dijalankan ulang tanpa pemanasan ...');
    passthru($perintah, $kode);
    exit($kode);
}
exit(proc_close($proses));
