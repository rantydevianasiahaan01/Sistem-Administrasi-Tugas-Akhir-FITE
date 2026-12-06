<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Urutan seeder (S-10.6). Skema dibuat oleh `schema/` (Sequelize), bukan
 * php artisan migrate. Jalankan: php artisan db:seed
 *
 *  1. RoleSeeder            peran spatie (semua lingkungan)
 *  2. StudyProgramSeeder    prodi S1IF/S1SI/S1TE dengan id tetap (semua lingkungan)
 *  3. ContractSampleSeeder  skenario kontrak TAIF-1..4, id sama dengan SampleData (local/testing)
 *  4. DemoUserSeeder        BAAF awal; Koordinator per prodi dan akun demo (local/testing)
 *  5. Modul2RevisionDemoSeeder  revisi pasca sempro kelompok 1: berita acara, lembar masukan, tenggat (local/testing)
 *
 * ContractSampleSeeder harus sebelum DemoUserSeeder: hanya boleh satu Koordinator
 * aktif per prodi, dan Koordinator prodi 1 adalah K1 dari data contoh.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            StudyProgramSeeder::class,
            ContractSampleSeeder::class,
            DemoUserSeeder::class,
            EligibilityRequirementSeeder::class,
            Modul2RevisionDemoSeeder::class,
            Modul2ExamRoomDemoSeeder::class,
        ]);
    }
}
