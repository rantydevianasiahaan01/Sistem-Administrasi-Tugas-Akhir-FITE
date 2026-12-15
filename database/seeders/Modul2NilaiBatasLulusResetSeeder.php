<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Menghapus nilai akhir yang dibuat Modul2NilaiBatasLulusDemoSeeder (hanya local/testing).
 * Hanya baris bertanda seeder itu yang dihapus; nilai lain tidak disentuh.
 *
 * Jalankan: php artisan db:seed --class=Modul2NilaiBatasLulusResetSeeder
 */
class Modul2NilaiBatasLulusResetSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        // Hapus dulu, baru lapor: argumen pada `$this->command?->` tidak dievaluasi bila command kosong (mis. di tes).
        $dihapus = Modul2NilaiBatasLulusDemoSeeder::hapusBuatanSeeder();
        $this->command?->info("{$dihapus} nilai contoh dihapus.");
    }
}
