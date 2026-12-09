<?php

// Router php -S untuk scripts/serve.php: sama dengan router bawaan Laravel (resources/server.php),
// tanpa baris "URI: ..." di terminal karena waktunya sudah dicatat oleh WaktuPermintaanLokal.

$publicPath = getcwd();
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '');

if ($uri !== '/' && file_exists($publicPath.$uri)) {
    return false; // berkas statis (CSS/JS/gambar) dilayani langsung oleh php -S
}

// Pengaturan server lokal dari scripts/serve.php (lihat langkah terakhir di sana). Dibaca di proses php -S ini sendiri
// agar berlaku juga di Windows.
$serverLokal = @include dirname($publicPath).'/storage/framework/server-lokal.php';
if (is_array($serverLokal)) {
    define('FITE_SERVER_LOKAL', $serverLokal);
    foreach ($serverLokal['env'] ?? [] as $kunci => $nilai) {
        putenv("$kunci=$nilai");
        $_ENV[$kunci] = $_SERVER[$kunci] = $nilai;
    }
}

require_once $publicPath.'/index.php';
