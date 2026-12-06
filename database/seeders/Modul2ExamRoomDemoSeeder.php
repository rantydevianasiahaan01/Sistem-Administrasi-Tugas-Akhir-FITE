<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Jadwal terbit contoh (tahap Sidang TA-II, hari ini) untuk mencoba Ruang Ujian dosen (hanya local/testing).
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

        $this->command?->info("Ruang Ujian contoh: /ruang-ujian/{$scheduleId} (masuk sebagai Ketua Sidang, mis. dosen 101)");
    }
}
