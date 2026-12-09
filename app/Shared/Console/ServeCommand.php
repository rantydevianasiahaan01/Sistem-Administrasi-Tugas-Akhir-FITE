<?php

declare(strict_types=1);

namespace App\Shared\Console;

use App\Shared\Support\ServerLokal;
use Illuminate\Foundation\Console\ServeCommand as LaravelServeCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * `php artisan serve` dengan pengaturan cepat yang sama seperti `composer run serve`
 * (OPcache aktif, realpath cache, Xdebug mati; lihat ServerLokal).
 *
 * Dulu `php artisan serve` biasa terasa berat saat pindah halaman (8 Des 2026), karena PHP mode CLI
 * mematikan OPcache. Dengan perintah ini anggota tim yang terbiasa menjalankan `php artisan serve`
 * atau `composer run dev` otomatis mendapat server cepat juga.
 */
#[AsCommand(name: 'serve')]
final class ServeCommand extends LaravelServeCommand
{
    /**
     * Sebelum server menyala (9 Des 2026): halaman tampil tanpa CSS bila public/hot tertinggal dari Vite dev server
     * yang sudah berhenti, atau bila public/build belum dibangun. Keduanya diperiksa sekali di sini.
     */
    public function handle()
    {
        $hot = public_path('hot');
        if (is_file($hot)) {
            $url = parse_url(trim((string) file_get_contents($hot)));
            $soket = @fsockopen(trim((string) ($url['host'] ?? '127.0.0.1'), '[]'), (int) ($url['port'] ?? 5173), $errno, $errstr, 0.5);
            if ($soket === false) {
                @unlink($hot);
                $this->components->warn('public/hot dihapus: Vite dev server tidak berjalan, aset dimuat dari public/build.');
            } else {
                fclose($soket);
            }
        }
        if (! is_file($hot) && ! is_file(public_path('build/manifest.json'))) {
            $this->components->error('Tampilan belum dibangun (public/build kosong). Jalankan dulu: npm run build');

            return self::FAILURE;
        }

        return parent::handle();
    }

    protected function serverCommand()
    {
        $perintah = parent::serverCommand(); // [php, '-S', host:port, server.php]
        $php = array_shift($perintah);
        $flags = [];
        foreach (ServerLokal::flagPhp() as $flag) {
            $flags[] = '-d';
            $flags[] = $flag;
        }

        return [$php, ...$flags, ...$perintah];
    }
}
