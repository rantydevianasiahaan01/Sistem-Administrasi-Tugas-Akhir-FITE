<?php

declare(strict_types=1);

namespace App\Shared\Providers;

use App\Contracts\Modul2\Assessment\AssessmentStatusProvider;
use App\Shared\Fallbacks\NullAssessmentStatusProvider;
use Illuminate\Support\ServiceProvider;

/**
 * Mengisi kontrak publik yang belum terikat dengan Fake/fallback.
 * Berjalan di boot(), jadi setelah semua bindings.php fitur terdaftar.
 * Harus didaftarkan PALING AKHIR di bootstrap/providers.php.
 */
final class Modul1ContractFallbackProvider extends ServiceProvider
{
    /**
     * Kontrak => Fake. Diisi di Fase 7 dari Spesifikasi Kontrak §5.2,
     * mis. PeriodReader::class => FakePeriodReader::class.
     *
     * @var array<class-string, class-string>
     */
    private const FAKES = [];

    /**
     * Kontrak milik Modul 2 yang dibaca Modul 1. Selalu hanya mengisi
     * bila belum terikat, terlepas dari mode.
     *
     * @var array<class-string, class-string>
     */
    private const MODUL2_FALLBACKS = [
        AssessmentStatusProvider::class => NullAssessmentStatusProvider::class,
    ];

    public function boot(): void
    {
        $forceFake = config('modul1.contracts') === 'fake';

        foreach (self::FAKES as $contract => $fake) {
            if ($forceFake || ! $this->app->bound($contract)) {
                $this->app->bind($contract, $fake);
            }
        }

        foreach (self::MODUL2_FALLBACKS as $contract => $fallback) {
            if (! $this->app->bound($contract)) {
                $this->app->bind($contract, $fallback);
            }
        }
    }
}
