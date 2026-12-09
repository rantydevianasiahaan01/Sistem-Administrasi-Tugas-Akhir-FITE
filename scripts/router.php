<?php

// Router php -S untuk scripts/serve.php: sama dengan router bawaan Laravel (resources/server.php),
// tanpa baris "URI: ..." di terminal karena waktunya sudah dicatat oleh WaktuPermintaanLokal.

$publicPath = getcwd();
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '');

// Aset hasil build bernama hash (public/build/assets/app-XXXX.js): peramban boleh menyimpannya selamanya, sehingga
// muat ulang halaman tidak mengantre unduhan CSS/JS lagi di server php -S yang hanya melayani satu permintaan sekaligus.
if (str_starts_with($uri, '/build/assets/') && is_file($publicPath.$uri)) {
    $jenis = ['js' => 'text/javascript', 'css' => 'text/css', 'woff2' => 'font/woff2', 'woff' => 'font/woff', 'svg' => 'image/svg+xml', 'png' => 'image/png'];
    header('Content-Type: '.($jenis[pathinfo($uri, PATHINFO_EXTENSION)] ?? 'application/octet-stream'));
    header('Cache-Control: public, max-age=31536000, immutable');
    header('Content-Length: '.filesize($publicPath.$uri));
    readfile($publicPath.$uri);

    return true;
}

if ($uri !== '/' && file_exists($publicPath.$uri)) {
    return false; // berkas statis lain (gambar, favicon) dilayani langsung oleh php -S
}

require_once $publicPath.'/index.php';
