<?php

// Router php -S untuk scripts/serve.php: sama dengan router bawaan Laravel (resources/server.php),
// tanpa baris "URI: ..." di terminal karena waktunya sudah dicatat oleh WaktuPermintaanLokal.

$publicPath = getcwd();
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '');

// CSS dan JavaScript dikirim terkompresi gzip, seperti server produksi (app.css ±290 KB menjadi ±43 KB, livewire.js
// ±600 KB menjadi ±130 KB). php -S sendiri tidak pernah mengompresi, sehingga Lighthouse menilai CSS memblokir
// tampilan lebih dari satu detik. Peramban tetap memeriksa ulang setiap kali (no-cache + ETag), jadi setelah
// npm run build atau composer update berkas baru langsung dipakai. Mengembalikan false bila tidak bisa dikompresi.
$kirimGzip = static function (string $berkas, string $jenis): bool {
    if (! is_file($berkas) || ! function_exists('gzencode') || ! str_contains((string) ($_SERVER['HTTP_ACCEPT_ENCODING'] ?? ''), 'gzip')) {
        return false;
    }
    $etag = '"'.md5($berkas.filemtime($berkas).filesize($berkas)).'-gz"';
    header('Content-Type: '.$jenis);
    header('Cache-Control: no-cache');
    header('ETag: '.$etag);
    header('Vary: Accept-Encoding');
    if (trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? '')) === $etag) {
        http_response_code(304);

        return true;
    }
    $isi = gzencode((string) file_get_contents($berkas), 6);
    header('Content-Encoding: gzip');
    header('Content-Length: '.strlen($isi));
    echo $isi;

    return true;
};
$jenisTeks = ['css' => 'text/css; charset=UTF-8', 'js' => 'text/javascript; charset=UTF-8'];

if ($uri !== '/' && file_exists($publicPath.$uri)) {
    $jenis = $jenisTeks[strtolower(pathinfo($uri, PATHINFO_EXTENSION))] ?? null;
    if ($jenis !== null && str_starts_with($uri, '/build/') && $kirimGzip($publicPath.$uri, $jenis)) {
        return true;
    }

    return false; // berkas statis lain (gambar, font) dilayani langsung oleh php -S
}

// Skrip Livewire dan Flux biasanya dikirim route Laravel tanpa kompresi; di sini dikirim langsung dari vendor.
// Flux Pro tidak disentuh (berkasnya berbeda), begitu pula URL lain.
$vendor = dirname($publicPath).'/vendor/livewire';
if (preg_match('#^/livewire-[^/]+/(livewire(?:\.min)?\.js)$#', $uri, $m) === 1 && $kirimGzip("$vendor/livewire/dist/{$m[1]}", $jenisTeks['js'])) {
    return true;
}
if (preg_match('#^/flux/flux(\.min)?\.js$#', $uri) === 1 && ! is_dir("$vendor/flux-pro") && $kirimGzip("$vendor/flux/dist/flux-lite.min.js", $jenisTeks['js'])) {
    return true;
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

// Pemanasan OPcache (dipanggil sekali oleh scripts/serve.php setelah server menyala): menerjemahkan berkas PHP yang
// dipakai aplikasi ke memori sebelum klik pertama. Tanpa ini klik pertama di setiap halaman membaca ±1.000 berkas dari
// disk satu per satu; di Windows bisa 10-30 detik. Daftar berkas diambil dari klik-klik sebelumnya
// (storage/framework/berkas-terpakai.txt, dicatat di bawah) ditambah kode aplikasi dan tampilan terkompilasi.
$daftarTerpakai = dirname($publicPath).'/storage/framework/berkas-terpakai.txt';
if ($uri === '/__fite/hangatkan' && defined('FITE_SERVER_LOKAL') && function_exists('opcache_compile_file')) {
    set_time_limit(0);
    $akar = dirname($publicPath);
    $mulai = microtime(true);
    $berkasPhp = is_file($daftarTerpakai) ? file($daftarTerpakai, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];
    $folder = ['app', 'storage/framework/views'];
    if ($berkasPhp === []) {
        $folder = [...$folder, 'vendor/laravel/framework/src/Illuminate', 'vendor/livewire']; // pertama kali
    }
    foreach ($folder as $f) {
        if (! is_dir("$akar/$f")) {
            continue;
        }
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$akar/$f", FilesystemIterator::SKIP_DOTS)) as $berkas) {
            if ($berkas->getExtension() === 'php' && preg_match('#[\\\\/](tests?|Tests?|stubs|lang)[\\\\/]#', $berkas->getPathname()) !== 1) {
                $berkasPhp[] = $berkas->getPathname();
            }
        }
    }
    $jumlah = 0;
    foreach (array_unique($berkasPhp) as $jalur) {
        try {
            if (is_file($jalur) && ! opcache_is_script_cached($jalur) && @opcache_compile_file($jalur)) {
                $jumlah++;
            }
        } catch (Throwable) {
            // dilewati; dimuat biasa saat dibutuhkan
        }
    }
    header('Content-Type: text/plain');
    echo $jumlah.' '.round((microtime(true) - $mulai) * 1000);

    return true;
}

// Catat berkas PHP yang dipakai setiap permintaan (hanya yang belum tercatat) untuk pemanasan berikutnya.
if (defined('FITE_SERVER_LOKAL')) {
    register_shutdown_function(static function () use ($daftarTerpakai): void {
        $lama = is_file($daftarTerpakai) ? file($daftarTerpakai, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];
        $baru = array_diff(get_included_files(), $lama);
        if ($baru !== []) {
            @file_put_contents($daftarTerpakai, implode(PHP_EOL, $baru).PHP_EOL, FILE_APPEND | LOCK_EX);
        }
    });
}

require_once $publicPath.'/index.php';
