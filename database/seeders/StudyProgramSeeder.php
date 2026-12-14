<?php

declare(strict_types=1);

namespace Database\Seeders;

use Database\Seeders\Concerns\ResetsIdentitySequences;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Prodi FITE dengan id tetap. Id 1 = S1IF dipakai SampleData/ContractSampleSeeder.
 * Upsert per id, jadi aman dijalankan ulang.
 */
class StudyProgramSeeder extends Seeder
{
    use ResetsIdentitySequences;

    public const PROGRAMS = [
        1 => ['code' => 'S1IF', 'name' => 'S1 Informatika'],
        2 => ['code' => 'S1SI', 'name' => 'S1 Sistem Informasi'],
        3 => ['code' => 'S1TE', 'name' => 'S1 Teknik Elektro'],
    ];

    public function run(): void
    {
        $now = now();
        $rows = [];
        foreach (self::PROGRAMS as $id => $p) {
            $rows[] = ['id' => $id, 'code' => $p['code'], 'name' => $p['name'], 'is_active' => true, 'created_at' => $now, 'updated_at' => $now];
        }

        DB::table('study_programs')->upsert($rows, ['id'], ['code', 'name', 'updated_at']);
        $this->resetIdentitySequences(['study_programs']);

        $this->command?->info('Prodi: '.implode(', ', array_column(self::PROGRAMS, 'code')));
    }
}
