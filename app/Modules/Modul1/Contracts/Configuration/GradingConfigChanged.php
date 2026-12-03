<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Contracts\Configuration;

/**
 * Event domain: Grading mengubah bobot, porsi, skala, atau klasifikasi prodi-periode.
 * Listener sinkron milik Configuration menaikkan program_configurations.version
 * di transaksi yang sama (Rancangan Skema Konfigurasi v2.0 §6).
 */
final readonly class GradingConfigChanged
{
    public function __construct(
        public int $studyProgramId,
        public int $periodId,
    ) {}
}
