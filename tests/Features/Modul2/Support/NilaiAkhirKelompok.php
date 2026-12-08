<?php

declare(strict_types=1);

namespace Tests\Features\Modul2\Support;

use App\Models\AccountType;
use App\Models\User;
use Database\Seeders\Modul2FinalGradeDemoSeeder;
use Illuminate\Support\Facades\DB;
use Tests\Features\Modul1\Support\Seed;

/**
 * Data uji Nilai Akhir: kelompok TAIF-1 yang sudah menyelesaikan Sidang TA-I (kegiatan terakhir) dengan nilai dosen terkunci
 * (pembimbing 80, penguji 90 → NS 87, NB 80), komponen administrasi TA-I (bobot sidang 40, bimbingan 45, administrasi 15),
 * dan skala nilai A ≥ 81, AB ≥ 76, B ≥ 71, C ≥ 56 (batas lulus), E. Fase TA-II tidak dikonfigurasi.
 */
final class NilaiAkhirKelompok
{
    /**
     * @return array{ruang: array, grup: object, koordinator: User, mahasiswa: list<int>}
     */
    public static function buat(bool $denganNilaiDosen = true): array
    {
        $ruang = RuangRubrik::buat();
        if ($denganNilaiDosen) {
            foreach (['supervisor_1' => 80, 'supervisor_2' => 80, 'examiner_1' => 90, 'examiner_2' => 90] as $peran => $nilai) {
                RuangRubrik::kirimNilai($ruang, $peran, $nilai);
            }
        }

        $r = $ruang['r'];
        $grup = DB::table('ta_groups')->where('id', $r['groupId'])->first();
        $berkas = (int) DB::table('files')->insertGetId([
            'original_name' => 'ba.pdf', 'stored_name' => 'ba.pdf', 'path' => 'ba-nilai-'.$r['scheduleId'].'.pdf', 'mime_type' => 'application/pdf',
            'size' => 10, 'checksum_sha256' => str_repeat('d', 64), 'uploaded_by' => $r['lecturers']['supervisor_1'], 'uploaded_at' => now(),
        ]);
        $beritaAcara = (int) DB::table('minutes_submissions')->insertGetId([
            'assessment_schedule_id' => $r['scheduleId'], 'version' => 1, 'minutes_number' => 'BA-NILAI-'.$r['scheduleId'], 'outcome' => 'passed_without_revision',
            'file_id' => $berkas, 'submitted_by' => $r['lecturers']['supervisor_1'], 'submitted_at' => now(),
        ]);
        DB::table('assessment_results')->insert([
            'assessment_schedule_id' => $r['scheduleId'], 'outcome' => 'passed_without_revision', 'minutes_number' => 'BA-NILAI-'.$r['scheduleId'],
            'decided_by' => $r['lecturers']['supervisor_1'], 'decided_at' => now(), 'minutes_submission_id' => $beritaAcara,
        ]);

        Modul2FinalGradeDemoSeeder::komponenAdministrasi((int) $grup->study_program_id, (int) $grup->academic_period_id);
        DB::table('assessment_components')->where('study_program_id', $grup->study_program_id)->where('phase', 'ta_2')->delete();
        self::aturSkala($grup, [['A', 4.0, 81, 100, false], ['AB', 3.5, 76, 80.99, false], ['B', 3.0, 71, 75.99, false], ['C', 2.0, 56, 70.99, true], ['E', 0.0, 0, 55.99, false]]);

        return [
            'ruang' => $ruang,
            'grup' => $grup,
            'koordinator' => User::query()->findOrFail(Seed::user(AccountType::Coordinator, $grup->study_program_id)->id),
            'mahasiswa' => $ruang['students'],
        ];
    }

    /** Ganti skala nilai prodi: [huruf, bobot, batas bawah, batas atas, batas lulus]. */
    public static function aturSkala(object $grup, array $rentang): void
    {
        DB::table('grade_scales')->where('study_program_id', $grup->study_program_id)->where('academic_period_id', $grup->academic_period_id)->delete();
        foreach ($rentang as [$huruf, $bobot, $bawah, $atas, $lulus]) {
            DB::table('grade_scales')->insert([
                'study_program_id' => $grup->study_program_id, 'academic_period_id' => $grup->academic_period_id, 'letter' => $huruf,
                'grade_point' => $bobot, 'min_score' => $bawah, 'max_score' => $atas, 'is_min_pass' => $lulus, 'is_max_extra_window' => false,
            ]);
        }
    }
}
