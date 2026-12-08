<?php

// Router php -S untuk scripts/serve.php: sama dengan router bawaan Laravel (resources/server.php),
// tanpa baris "URI: ..." di terminal karena waktunya sudah dicatat oleh WaktuPermintaanLokal.

$publicPath = getcwd();
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '');

if ($uri !== '/' && file_exists($publicPath.$uri)) {
    return false; // berkas statis (CSS/JS/gambar) dilayani langsung oleh php -S
}

require_once $publicPath.'/index.php';
