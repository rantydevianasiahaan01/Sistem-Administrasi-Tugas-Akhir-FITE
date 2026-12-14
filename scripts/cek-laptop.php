<?php

/*
 * Pemeriksaan kecepatan laptop untuk server lokal:  php scripts/cek-laptop.php
 *
 * Mengukur hal-hal yang dilakukan Laravel di SETIAP klik: memeriksa berkas (tampilan Blade, kelas PHP), menulis
 * berkas sesi/cache dengan kunci, dan kueri ke PostgreSQL. Di server Linux semuanya hanya beberapa milidetik.
 * Bila salah satu angka di laptop jauh lebih besar, di situlah penyebab perpindahan halaman terasa berat.
 * Tidak mengubah apa pun selain satu berkas uji sementara di storage/framework/cache (dihapus lagi).
 */

declare(strict_types=1);

$root = dirname(__DIR__);
$hasil = [];
$baris = static function (string $label, float $ms, float $batas, string $ket = '') use (&$hasil): void {
    $status = $ms <= $batas ? 'OK   ' : 'LAMBAT';
    $hasil[] = $status !== 'OK   ';
    printf("  [%s] %-46s %8.1f ms%s\n", $status, $label, $ms, $ket !== '' ? '  ('.$ket.')' : '');
};

echo PHP_EOL.'Pemeriksaan laptop untuk server lokal Sistem Administrasi TA FITE'.PHP_EOL;
echo '  PHP '.PHP_VERSION.' · '.PHP_OS_FAMILY.' · folder: '.$root.PHP_EOL;
foreach (['OneDrive', 'Google Drive', 'GoogleDrive', 'My Drive', 'Dropbox', 'iCloud'] as $sinkron) {
    if (stripos($root, $sinkron) !== false) {
        echo "  ! Folder proyek berada di dalam folder sinkronisasi ($sinkron). Ini sangat memperlambat setiap klik.".PHP_EOL;
    }
}
echo PHP_EOL;

// 1. Memeriksa berkas yang ada (setiap klik: ratusan kali untuk tampilan Blade & kelas PHP).
$berkas = array_slice(glob($root.'/vendor/laravel/framework/src/Illuminate/*/*.php') ?: [], 0, 200);
clearstatcache();
$t = microtime(true);
for ($i = 0; $i < 3; $i++) {
    foreach ($berkas as $f) {
        clearstatcache(false, $f);
        is_file($f);
    }
}
$n = max(1, 3 * count($berkas));
$msPer = (microtime(true) - $t) * 1000 / $n;
$baris('Memeriksa 500 berkas (rata-rata x 500)', $msPer * 500, 60, sprintf('%.3f ms per berkas', $msPer));

// 2. Memeriksa berkas yang tidak ada (pencarian tampilan/komponen).
$t = microtime(true);
for ($i = 0; $i < 300; $i++) {
    is_file($root.'/storage/framework/views/tidak-ada-'.$i.'.php');
}
$baris('Memeriksa 300 berkas yang tidak ada', (microtime(true) - $t) * 1000, 40);

// 3. Membaca & menulis berkas dengan kunci (sesi dan cache berbasis berkas).
$uji = $root.'/storage/framework/cache/cek-laptop-'.getmypid().'.tmp';
@mkdir(dirname($uji), 0775, true);
$t = microtime(true);
for ($i = 0; $i < 20; $i++) {
    file_put_contents($uji, str_repeat('x', 2048).$i, LOCK_EX);
    $h = fopen($uji, 'r');
    flock($h, LOCK_SH);
    stream_get_contents($h);
    flock($h, LOCK_UN);
    fclose($h);
}
@unlink($uji);
$baris('Tulis + baca berkas sesi (20 kali)', (microtime(true) - $t) * 1000, 60);

// 4. Memuat kelas Laravel (OPcache aktif di server; di sini tanpa OPcache sebagai pembanding).
$t = microtime(true);
require $root.'/vendor/autoload.php';
$baris('Memuat autoloader Composer', (microtime(true) - $t) * 1000, 150);

// 5. PostgreSQL: koneksi dan 30 kueri sederhana, memakai pengaturan .env.
$env = [];
foreach (file($root.'/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $l) {
    if (preg_match('/^\s*([A-Z_]+)\s*=\s*"?([^"#]*)"?/', $l, $m) === 1) {
        $env[$m[1]] = trim($m[2]);
    }
}
try {
    $t = microtime(true);
    $pdo = new PDO(sprintf('pgsql:host=%s;port=%s;dbname=%s', $env['DB_HOST'] ?? '127.0.0.1', $env['DB_PORT'] ?? '5432', $env['DB_DATABASE'] ?? ''),
        $env['DB_USERNAME'] ?? '', $env['DB_PASSWORD'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $baris('Membuka koneksi PostgreSQL ('.($env['DB_HOST'] ?? '127.0.0.1').')', (microtime(true) - $t) * 1000, 150);
    $t = microtime(true);
    for ($i = 0; $i < 30; $i++) {
        $pdo->query('select 1')->fetchColumn();
    }
    $baris('30 kueri ke PostgreSQL', (microtime(true) - $t) * 1000, 60);
} catch (Throwable $e) {
    echo '  [GAGAL ] PostgreSQL: '.$e->getMessage().PHP_EOL;
    $hasil[] = true;
}

// 6. Pengaturan .env yang memengaruhi kecepatan.
echo PHP_EOL.'  .env: SESSION_DRIVER='.($env['SESSION_DRIVER'] ?? '-').', CACHE_STORE='.($env['CACHE_STORE'] ?? '-')
    .', QUEUE_CONNECTION='.($env['QUEUE_CONNECTION'] ?? '-').', DB_HOST='.($env['DB_HOST'] ?? '-').PHP_EOL;
echo '  OPcache di php.ini: '.(extension_loaded('Zend OPcache') ? 'termuat' : 'belum termuat (composer run serve tetap menyalakannya)')
    .' · Xdebug: '.(extension_loaded('xdebug') ? 'TERPASANG (memperlambat)' : 'tidak ada').PHP_EOL;

echo PHP_EOL.(in_array(true, $hasil, true)
    ? 'Ada baris LAMBAT. Kirim tangkapan layar hasil ini ke tim agar penyebabnya bisa diperbaiki.'
    : 'Semua cepat. Bila halaman tetap terasa berat, penyebabnya di peramban; kirim hasil ini ke tim.').PHP_EOL.PHP_EOL;
