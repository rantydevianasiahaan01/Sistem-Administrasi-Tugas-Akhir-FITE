<?php

declare(strict_types=1);

namespace App\Shared\Providers;

use App\Shared\Console\EncryptColumns;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

/**
 * Menolak migrate*, db:wipe, dan schema:dump. Skema hanya dikelola lewat
 * schema/ (Sequelize). RefreshDatabase ikut tertolak, jadi tes memakai
 * DatabaseTransactions.
 */
final class SharedServiceProvider extends ServiceProvider
{
    /** @var list<string> */
    private const BLOCKED_PREFIXES = ['migrate', 'db:wipe', 'schema:dump'];

    public function boot(): void
    {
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
