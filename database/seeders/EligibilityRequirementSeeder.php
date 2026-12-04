<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Syarat kelayakan TA bawaan untuk setiap periode AKTIF yang belum punya syarat (demo lokal; di
 * produksi diisi Koordinator TA lewat Konfigurasi Prodi). Nilai mengikuti Pedoman TA (Figma M02).
 * Aman dijalankan ulang.
 */
class EligibilityRequirementSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            ['Jumlah sks lulus', 'number', '110', null],
            ['IPK', 'number', '2.00', null],
            ['Nilai Perilaku', 'letter', 'B', null],
            ['Sertifikat Bahasa Inggris', 'number', null, ['TOEFL ITP ≥ 475', 'IELTS ≥ 5.5']],
        ];

        $periods = DB::table('academic_periods')->where('status', 'active')->get(['id', 'study_program_id']);
        foreach ($periods as $p) {
            if (DB::table('eligibility_requirements')->where('academic_period_id', $p->id)->exists()) {
                continue;
            }
            foreach ($defaults as [$name, $type, $min, $alternatives]) {
                DB::table('eligibility_requirements')->insert([
                    'study_program_id' => $p->study_program_id, 'academic_period_id' => $p->id,
                    'name' => $name, 'value_type' => $type, 'min_value' => $min,
                    'alternatives' => $alternatives ? json_encode($alternatives) : null,
                    'requires_proof' => true, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
        $this->command?->info('Syarat kelayakan bawaan siap untuk '.$periods->count().' periode aktif.');
    }
}
