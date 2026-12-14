<?php

declare(strict_types=1);

namespace App\Shared\Http\Middleware;

use Closure;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Symfony\Component\HttpFoundation\Response;

/**
 * Waktu proses setiap permintaan, HANYA di server pengembangan lokal (php -S, APP_ENV=local).
 *
 *  - Header `Server-Timing` (DevTools → Network → Timing) untuk semua server lokal.
 *  - Satu baris di terminal untuk `composer run serve` / scripts/dev.ps1 (variabel FITE_LOG_WAKTU dari
 *    scripts/serve.php), contoh:  09:01:31  GET  /kelompok/5   182 ms  ·  9 kueri 12 ms
 *    `php artisan serve` sudah mencetak waktunya sendiri, jadi barisnya tidak digandakan.
 *
 * Tujuannya agar lambat/tidaknya perpindahan halaman di laptop masing-masing bisa dilihat dengan angka.
 * Di server produksi (PHP-FPM) middleware ini langsung melewatkan permintaan.
 */
final class WaktuPermintaanLokal
{
    private int $kueri = 0;

    private float $waktuKueri = 0.0;

    /** @var list<string> isi kueri bila FITE_LOG_KUERI=1 (mencari kueri berulang/lambat) */
    private array $daftar = [];

    public function handle(Request $request, Closure $next): Response
    {
        if (! self::aktif()) {
            return $next($request);
        }

        Event::listen(QueryExecuted::class, function (QueryExecuted $e): void {
            $this->kueri++;
            $this->waktuKueri += $e->time;
            if (self::opsi('kueri') || getenv('FITE_LOG_KUERI')) {
                $this->daftar[] = sprintf('%6.1f ms  %s', $e->time, mb_strimwidth((string) preg_replace('/\s+/', ' ', $e->sql), 0, 160, '…'));
            }
        });

        $response = $next($request);
        $total = (microtime(true) - self::mulai()) * 1000;
        $response->headers->set('Server-Timing', sprintf('app;dur=%.1f, db;desc="%d kueri";dur=%.1f', $total, $this->kueri, $this->waktuKueri));

        return $response;
    }

    public function terminate(Request $request, Response $response): void
    {
        if (! self::aktif() || ! (self::opsi('log') || getenv('FITE_LOG_WAKTU'))) {
            return;
        }

        $ms = (microtime(true) - self::mulai()) * 1000;
        $jenis = $request->headers->has('X-Livewire') ? 'aksi' : ($request->headers->has('X-Livewire-Navigate') ? 'pindah' : $request->method());
        $warna = $ms >= 1000 ? "\e[31m" : ($ms >= 400 ? "\e[33m" : "\e[32m"); // merah ≥ 1 dtk, kuning ≥ 400 ms
        file_put_contents('php://stderr', sprintf(
            "  %s  %-6s %-42s %s%5.0f ms\e[0m  ·  %d kueri %.0f ms\n",
            now('Asia/Jakarta')->format('H:i:s'), $jenis, mb_strimwidth('/'.ltrim($request->path(), '/'), 0, 42, '…'), $warna, $ms, $this->kueri, $this->waktuKueri,
        ).implode('', array_map(fn (string $q) => "            {$q}\n", $this->daftar)));
    }

    private static function aktif(): bool
    {
        // composer run serve (scripts/router.php) selalu aktif; php artisan serve hanya bila APP_ENV=local.
        return PHP_SAPI === 'cli-server' && (defined('FITE_SERVER_LOKAL') || app()->isLocal());
    }

    /** Opsi dari scripts/serve.php yang dibaca scripts/router.php (storage/framework/server-lokal.php). */
    private static function opsi(string $kunci): bool
    {
        return defined('FITE_SERVER_LOKAL') && (bool) (constant('FITE_SERVER_LOKAL')[$kunci] ?? false);
    }

    private static function mulai(): float
    {
        return defined('LARAVEL_START') ? LARAVEL_START : (float) $_SERVER['REQUEST_TIME_FLOAT'];
    }
}
