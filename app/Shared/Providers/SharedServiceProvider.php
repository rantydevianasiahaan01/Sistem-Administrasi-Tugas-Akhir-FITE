<?php

declare(strict_types=1);

namespace App\Shared\Providers;

use App\Shared\Console\BlockedSchemaCommand;
use App\Shared\Console\EncryptColumns;
use App\Shared\Console\ServeCommand;
use App\Shared\Http\Middleware\WaktuPermintaanLokal;
use App\Shared\Support\DataVersion;
use App\Shared\Support\RequestMemo;
use Illuminate\Console\Application as Artisan;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Events\TransactionRolledBack;
use Illuminate\Foundation\Console\ServeCommand as LaravelServeCommand;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

/**
 * Memo baca per request (RequestMemo) dan pendengar pengosongnya.
 *
 * Menolak migrate*, db:wipe, dan schema:dump. Skema hanya dikelola lewat
 * schema/ (Sequelize). RefreshDatabase ikut tertolak, jadi tes memakai
 * DatabaseTransactions.
 *
 * Dua lapis:
 * 1. Perintah yang dikenal diganti BlockedSchemaCommand saat aplikasi Artisan dibuat. Ini berlaku di
 *    terminal, Artisan::call() dari kode, dan tes. (Laravel tidak memicu CommandStarting selama tes
 *    unit, jadi lapis 2 saja tidak cukup: tes yang memanggil migrate:fresh pernah mengosongkan
 *    ta_paperless_test, ditemukan 7 Des 2026.)
 * 2. Listener CommandStarting untuk perintah lain berawalan sama (mis. dari paket baru).
 */
final class SharedServiceProvider extends ServiceProvider
{
    /** @var list<string> */
    public const BLOCKED_COMMANDS = [
        'migrate', 'migrate:fresh', 'migrate:install', 'migrate:refresh', 'migrate:reset',
        'migrate:rollback', 'migrate:status', 'db:wipe', 'schema:dump',
    ];

    /** @var list<string> */
    private const BLOCKED_PREFIXES = ['migrate', 'db:wipe', 'schema:dump'];

    public function register(): void
    {
        $this->app->scoped(RequestMemo::class);
        $this->app->scoped(DataVersion::class);
        $this->app->singleton(WaktuPermintaanLokal::class); // handle() dan terminate() memakai objek yang sama

        // `php artisan serve` dengan OPcache aktif: menggantikan perintah bawaan Laravel bernama sama.
        $this->app->extend(LaravelServeCommand::class, fn () => new ServeCommand);
    }

    public function boot(): void
    {
        // Memo baca per request: kosongkan pada setiap query tulis / rollback agar tidak pernah basi.
        Event::listen(QueryExecuted::class, function (QueryExecuted $e): void {
            if (RequestMemo::isWrite($e->sql)) {
                $this->app->make(RequestMemo::class)->flush();
                $this->app->make(DataVersion::class)->noteWrite($e->sql);
            }
        });
        $this->app->terminating(fn () => $this->app->make(DataVersion::class)->settle());
        Event::listen(TransactionRolledBack::class, fn () => $this->app->make(RequestMemo::class)->flush());

        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->commands([EncryptColumns::class]); // FR-M00-11

        Artisan::starting(function (Artisan $artisan): void {
            foreach (self::BLOCKED_COMMANDS as $name) {
                $artisan->addCommand(new BlockedSchemaCommand($name));
            }
        });

        Event::listen(CommandStarting::class, function (CommandStarting $event): void {
            $command = (string) $event->command;

            foreach (self::BLOCKED_PREFIXES as $prefix) {
                if (str_starts_with($command, $prefix)) {
                    throw new RuntimeException(
                        "Perintah '{$command}' diblokir. Skema database hanya dikelola lewat schema/ (Sequelize). Lihat docs/SCHEMA.md."
                    );
                }
            }
        });
    }
}
