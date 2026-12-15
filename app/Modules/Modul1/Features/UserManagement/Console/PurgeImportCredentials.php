<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\UserManagement\Console;

use App\Modules\Modul1\Features\UserManagement\Services\UserImportService;
use Illuminate\Console\Command;

/**
 * K-05 (docs/ANALISIS-KRIPTOGRAFI.md): hapus credentials.enc hasil impor pengguna yang tidak pernah diunduh
 * atau ditampilkan dalam batas waktu (bawaan 72 jam, MODUL1_IMPORT_CREDENTIALS_TTL_HOURS). Dijadwalkan per jam.
 */
final class PurgeImportCredentials extends Command
{
    protected $signature = 'users:purge-import-credentials {--hours= : Umur maksimum daftar kata sandi awal (jam)}';

    protected $description = 'Hapus daftar kata sandi awal impor pengguna yang tidak diunduh dalam batas waktu';

    public function handle(UserImportService $imports): int
    {
        $hours = (int) ($this->option('hours') ?? config('modul1.import_credentials_ttl_hours', 72));
        if ($hours < 1) {
            $this->error('--hours minimal 1.');

            return self::FAILURE;
        }
        $n = $imports->purgeExpiredCredentials($hours);
        $this->info("Daftar kata sandi awal dihapus: $n impor (lebih dari $hours jam).");

        return self::SUCCESS;
    }
}
