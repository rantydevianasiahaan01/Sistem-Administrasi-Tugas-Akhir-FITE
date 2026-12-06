<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Jadwal terbit contoh (tahap Sidang TA-II, hari ini) beserta lembar nilai terkunci untuk mencoba Ruang Ujian dosen (hanya local/testing).
 * Jadwal tahap itu dibuat Modul 7 (Penjadwalan) yang belum punya halaman, jadi barisnya dibuat langsung.
 * Jalankan: php artisan db:seed --class=Modul2ExamRoomDemoSeeder
 */
class Modul2ExamRoomDemoSeeder extends Seeder
{
    public function run(int $groupId = 1): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $stageId = (int) DB::table('stages')->where('name', 'Sidang TA-II')->orderBy('id')->value('id');
        $leader = (int) DB::table('group_lecturers')->where('ta_group_id', $groupId)->where('role', 'supervisor_1')->value('lecturer_id');
        $studentId = (int) DB::table('group_members')->where('ta_group_id', $groupId)->orderBy('id')->value('student_id');

        $submissionId = DB::table('assessment_submissions')->where('ta_group_id', $groupId)->where('stage_id', $stageId)->value('id')
            ?? DB::table('assessment_submissions')->insertGetId([
                'ta_group_id' => $groupId, 'stage_id' => $stageId, 'status' => 'scheduled', 'submitted_by' => $studentId,
                'submitted_at' => now()->subDays(10),
            ]);

        $scheduleId = DB::table('assessment_schedules')->where('assessment_submission_id', $submissionId)->value('id')
            ?? DB::table('assessment_schedules')->insertGetId([
                'assessment_submission_id' => $submissionId, 'exam_date' => now()->toDateString(), 'start_time' => '09:00',
                'time_set_by' => $leader, 'time_set_at' => now()->subDays(3), 'meeting_url' => 'https://meet.example.test/sidang-ta-ii',
                'venue_set_by' => $leader, 'venue_set_at' => now()->subDays(3), 'status' => 'published',
                'published_by' => $leader, 'published_at' => now()->subDays(2),
            ]);

        $this->rubrikSidang($stageId);

        // Nilai pembimbing dan penguji kini diisi lewat form rubrik di Ruang Ujian (F08.4, F08.7, F08.8);
        // lembar contoh lama tanpa butir dihapus agar alurnya nyata.
        DB::table('score_sheets')->where('assessment_schedule_id', $scheduleId)
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('score_items')->whereColumn('score_items.score_sheet_id', 'score_sheets.id'))
            ->delete();

        $this->command?->info("Ruang Ujian contoh: /ruang-ujian/{$scheduleId} (masuk sebagai Ketua Sidang, mis. dosen 101)");
    }

    /**
     * Butir rubrik sidang tahap tersebut bila belum ada: NS (komponen penguji; A 40, B1 5, B2 5, C 50, porsi pembimbing 15)
     * dan NB (komponen pembimbing; A 20, B1 20, B2 30, C1 20, C2 10).
     */
    private function rubrikSidang(int $stageId): void
    {
        $phase = DB::table('stages')->where('id', $stageId)->value('phase');
        $ns = DB::table('assessment_components')->where('phase', $phase)->whereNull('parent_id')->where('responsible_role', 'examiner_1')->orderBy('id')->first();
        $nb = DB::table('assessment_components')->where('phase', $phase)->whereNull('parent_id')->where('responsible_role', 'supervisor')->orderBy('id')->first();

        if ($ns !== null) {
            $this->butir($ns, [
                ['A · Deliverables', 40, 'Laporan akhir: kualitas isi dan kemampuan menulis'],
                ['B1 · Presentasi: Delivery', 5, 'Kontak mata, antusiasme, berbicara jelas'],
                ['B2 · Presentasi: Organization', 5, 'Koordinasi kelompok, pembukaan–isi–penutup, transisi mulus'],
                ['C · Tanya jawab', 50, 'Kemampuan menjawab: definisi masalah, studi literatur'],
            ]);

            // Porsi NS sesuai Figma: pembimbing 15% masing-masing, penguji 35% masing-masing.
            DB::table('component_assessor_shares')->where('assessment_component_id', $ns->id)->whereIn('assessor_role', ['examiner_1', 'examiner_2'])->update(['share' => 35]);

            if (! DB::table('component_assessor_shares')->where('assessment_component_id', $ns->id)->where('assessor_role', 'supervisor')->exists()) {
                DB::table('component_assessor_shares')->insert(['assessment_component_id' => $ns->id, 'assessor_role' => 'supervisor', 'share' => 15]);
            }
        }

        if ($nb !== null) {
            // NB = rata-rata dua pembimbing: porsi 50% masing-masing.
            DB::table('component_assessor_shares')->where('assessment_component_id', $nb->id)->where('assessor_role', 'supervisor')->update(['share' => 50]);

            $this->butir($nb, [
                ['A · Personality & nilai diri', 20, 'Antusiasme, motivasi, inisiatif, kemandirian, ketekunan'],
                ['B1 · Proses bimbingan', 20, 'Berinteraksi dan berdiskusi dengan pembimbing'],
                ['B2 · Proses bimbingan', 30, 'Proses pembimbingan TA'],
                ['C1 · Penguasaan materi', 20, 'Penguasaan konsep dalam lingkup yang ditargetkan'],
                ['C2 · Penguasaan materi', 10, 'Skill penunjang'],
            ]);
        }
    }

    /** @param  list<array{0: string, 1: int, 2: string}>  $butir */
    private function butir(object $induk, array $butir): void
    {
        if (DB::table('assessment_components')->where('parent_id', $induk->id)->exists()) {
            return;
        }

        foreach ($butir as [$nama, $bobot, $deskripsi]) {
            DB::table('assessment_components')->insert([
                'study_program_id' => $induk->study_program_id, 'academic_period_id' => $induk->academic_period_id, 'phase' => $induk->phase,
                'parent_id' => $induk->id, 'name' => $nama, 'weight' => $bobot, 'responsible_role' => $induk->responsible_role,
                'rubric' => json_encode([['label' => $nama, 'description' => $deskripsi, 'max_score' => 100]]),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }
}
