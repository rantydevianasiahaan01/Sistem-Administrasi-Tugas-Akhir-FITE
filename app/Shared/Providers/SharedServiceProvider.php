<?php

declare(strict_types=1);

namespace App\Shared\Providers;

use App\Shared\Console\EncryptColumns;
use App\Shared\Support\RequestMemo;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Events\TransactionRolledBack;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

/**
 * Memo baca per request (RequestMemo) dan pendengar pengosongnya.
 *
 * Menolak migrate*, db:wipe, dan schema:dump. Skema hanya dikelola lewat
 * schema/ (Sequelize). RefreshDatabase ikut tertolak, jadi tes memakai
 * DatabaseTransactions.
 */
final class SharedServiceProvider extends ServiceProvider
{
    /** @var list<string> */
    private const BLOCKED_PREFIXES = ['migrate', 'db:wipe', 'schema:dump'];

    public function register(): void
    {
        $this->app->scoped(RequestMemo::class);
    }

    public function boot(): void
    {
        // Memo baca per request: kosongkan pada setiap query tulis / rollback agar tidak pernah basi.
        Event::listen(QueryExecuted::class, function (QueryExecuted $e): void {
            if (RequestMemo::isWrite($e->sql)) {
                $this->app->make(RequestMemo::class)->flush();
            }
        });
        Event::listen(TransactionRolledBack::class, fn () => $this->app->make(RequestMemo::class)->flush());

        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->commands([EncryptColumns::class]); // FR-M00-11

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
