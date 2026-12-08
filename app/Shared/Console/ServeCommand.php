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
