<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\UserManagement\Jobs;

use App\Modules\Modul1\Features\UserManagement\Services\UserImportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Pemrosesan impor pengguna. Dengan QUEUE_CONNECTION=sync berjalan langsung di request;
 * dengan database queue berjalan di worker (Route API v3 §19.3: antrean 202 + polling).
 */
final class ProcessUserImport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 120;

    public int $tries = 1;

    public function __construct(
        public readonly int $importId,
        public readonly string $extension,
    ) {}

    public function handle(UserImportService $service): void
    {
        $service->process($this->importId, $this->extension);
    }
}
