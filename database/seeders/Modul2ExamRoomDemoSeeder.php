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

        $this->rubrikPenguji($stageId);

        // Nilai pembimbing (F08.7) belum punya halaman, jadi lembar terkunci contoh dibuat langsung.
        // Nilai penguji diisi lewat form rubrik di Ruang Ujian (F08.4/F08.8); lembar contoh lama dihapus.
        $penguji = DB::table('group_lecturers')->where('ta_group_id', $groupId)->whereIn('role', ['examiner_1', 'examiner_2'])->pluck('lecturer_id');
        DB::table('score_sheets')->where('assessment_schedule_id', $scheduleId)->whereIn('assessor_id', $penguji)
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('score_items')->whereColumn('score_items.score_sheet_id', 'score_sheets.id'))
            ->delete();

        foreach (DB::table('group_lecturers')->where('ta_group_id', $groupId)->where('is_active', true)->where('role', 'like', 'supervisor%')->get(['lecturer_id', 'role']) as $dosen) {
            $ada = DB::table('score_sheets')->where('assessment_schedule_id', $scheduleId)->where('assessor_id', $dosen->lecturer_id)->exists();

            if (! $ada && $studentId > 0) {
                DB::table('score_sheets')->insert([
                    'assessment_schedule_id' => $scheduleId, 'student_id' => $studentId, 'assessor_id' => $dosen->lecturer_id,
                    'assessor_role' => $dosen->role, 'component' => 'supervision',
                    'total_score' => 80, 'status' => 'locked', 'submitted_at' => now(), 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        $this->command?->info("Ruang Ujian contoh: /ruang-ujian/{$scheduleId} (masuk sebagai Ketua Sidang, mis. dosen 101)");
    }

    /** Butir rubrik sidang penguji (A 40, B1 5, B2 5, C 50) di bawah komponen "Nilai Penguji" tahap tersebut, bila belum ada. */
    private function rubrikPenguji(int $stageId): void
    {
        $phase = DB::table('stages')->where('id', $stageId)->value('phase');
        $induk = DB::table('assessment_components')->where('phase', $phase)->whereNull('parent_id')->where('responsible_role', 'examiner_1')->orderBy('id')->first();

        if ($induk === null || DB::table('assessment_components')->where('parent_id', $induk->id)->exists()) {
            return;
        }

        foreach ([
            ['A · Deliverables', 40, 'Laporan akhir: kualitas isi dan kemampuan menulis'],
            ['B1 · Presentasi: Delivery', 5, 'Kontak mata, antusiasme, berbicara jelas'],
            ['B2 · Presentasi: Organization', 5, 'Koordinasi kelompok, pembukaan–isi–penutup, transisi mulus'],
            ['C · Tanya jawab', 50, 'Kemampuan menjawab: definisi masalah, studi literatur'],
        ] as [$nama, $bobot, $deskripsi]) {
            DB::table('assessment_components')->insert([
                'study_program_id' => $induk->study_program_id, 'academic_period_id' => $induk->academic_period_id, 'phase' => $phase,
                'parent_id' => $induk->id, 'name' => $nama, 'weight' => $bobot, 'responsible_role' => 'examiner_1',
                'rubric' => json_encode([['label' => $nama, 'description' => $deskripsi, 'max_score' => 100]]),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }
}
