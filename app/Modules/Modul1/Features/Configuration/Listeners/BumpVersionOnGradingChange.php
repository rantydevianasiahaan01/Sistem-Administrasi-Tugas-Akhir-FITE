<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Listeners;

use App\Modules\Modul1\Contracts\Configuration\GradingConfigChanged;
use App\Modules\Modul1\Features\Configuration\Services\ConfigurationVersion;

/**
 * Listener SINKRON (tidak ShouldQueue): berjalan di transaksi Grading yang memicunya,
 * sehingga perubahan bobot/skala dan kenaikan version jadi atau batal bersama (R6, NFR-19).
 * Grading tidak memanggil Configuration secara langsung (L1 tidak bergantung pada L2).
 */
final class BumpVersionOnGradingChange
{
    public function __construct(private readonly ConfigurationVersion $version) {}

    public function handle(GradingConfigChanged $event): void
    {
        $this->version->bump($event->studyProgramId, $event->periodId);
    }
}
