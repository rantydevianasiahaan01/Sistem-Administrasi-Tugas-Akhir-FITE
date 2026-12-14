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
            // Format alternatif mengikuti EligibilityRequirementService: [{name, min_value}].
            ['Sertifikat Bahasa Inggris', 'number', null, [
                ['name' => 'TOEFL ITP', 'min_value' => '475'],
                ['name' => 'IELTS', 'min_value' => '5.5'],
            ]],
        ];

        $this->repairLegacyAlternatives();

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

    /**
     * Versi lama seeder ini (zip v6) menyimpan alternatif sebagai teks ("TOEFL ITP ≥ 475"), sehingga
     * halaman Pendaftaran error "Cannot access offset of type string on string". Ubah ke [{name, min_value}].
     */
    private function repairLegacyAlternatives(): void
    {
        $rows = DB::table('eligibility_requirements')->whereNotNull('alternatives')->get(['id', 'alternatives']);
        foreach ($rows as $row) {
            $alts = json_decode((string) $row->alternatives, true);
            if (! is_array($alts) || ! collect($alts)->contains(fn ($a) => is_string($a))) {
                continue;
            }
            $fixed = array_map(function ($a) {
                if (! is_string($a)) {
                    return $a;
                }
                [$name, $min] = array_pad(array_map('trim', preg_split('/≥|>=/u', $a, 2)), 2, '');

                return ['name' => $name, 'min_value' => $min];
            }, $alts);
            DB::table('eligibility_requirements')->where('id', $row->id)->update(['alternatives' => json_encode($fixed)]);
        }
    }
}
