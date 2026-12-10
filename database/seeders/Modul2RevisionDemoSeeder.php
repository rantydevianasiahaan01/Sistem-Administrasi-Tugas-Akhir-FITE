<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data contoh alur Revisi Pasca Seminar Proposal untuk satu kelompok (hanya local/testing):
 * berita acara terkonfirmasi, empat lembar masukan dosen, dan revisi berstatus in_progress dengan tenggat 3 hari.
 *
 * Fitur penghasilnya (F08.2, F08.3, F08.6, F09.1) belum punya halaman, jadi rantai data ini dibuat langsung.
 * Jalankan: php artisan db:seed --class=Modul2RevisionDemoSeeder
 */
class Modul2RevisionDemoSeeder extends Seeder
{
    /** Isi lembar masukan contoh per peran dosen. */
    private const FEEDBACK = [
        'examiner_1' => ['Feedback_Penguji_1_Sempro_TAIF-1_terisi.pdf', '15:36', 'Metrik evaluasi belum dijelaskan. Tambahkan precision@5, nDCG@10, dan skenario uji.'],
        'examiner_2' => ['Feedback_Penguji_2_Sempro_TAIF-1_terisi.pdf', '09:12', 'Perlu pembanding. Tambahkan baseline TF-IDF.'],
        'supervisor_1' => ['Feedback_Pembimbing_1_Sempro_TAIF-1_terisi.pdf', '10:05', 'Batasi korpus penelitian dan tuliskan pada batasan masalah.'],
        'supervisor_2' => ['Feedback_Pembimbing_2_Sempro_TAIF-1_terisi.pdf', '10:40', 'Jelaskan persamaan cosine similarity dan normalisasi L2.'],
    ];

    public function run(int $groupId = 1): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        if (DB::table('revisions')->where('ta_group_id', $groupId)->exists()) {
            return;
        }

        $this->ensureExaminers($groupId);

        $lecturers = DB::table('group_lecturers')
            ->where('ta_group_id', $groupId)->where('is_active', true)
            ->pluck('lecturer_id', 'role')->map(fn ($id): int => (int) $id)->all();

        $stageId = (int) DB::table('stages')->where('name', 'Seminar Proposal')->orderBy('id')->value('id');
        $studentId = (int) DB::table('group_members')->where('ta_group_id', $groupId)->orderBy('id')->value('student_id');

        self::seed($groupId, $stageId, $lecturers, $studentId);
    }

    /** Kelompok contoh hanya punya pembimbing; tambahkan dua penguji dari data contoh Modul 1. */
    private function ensureExaminers(int $groupId): void
    {
        $assignedBy = (int) DB::table('group_lecturers')->where('ta_group_id', $groupId)->value('assigned_by');

        foreach (['examiner_1' => 103, 'examiner_2' => 104] as $role => $lecturerId) {
            $exists = DB::table('group_lecturers')->where('ta_group_id', $groupId)->where('role', $role)->exists()
                || ! DB::table('users')->where('id', $lecturerId)->exists();

            if (! $exists) {
                DB::table('group_lecturers')->insert([
                    'ta_group_id' => $groupId, 'lecturer_id' => $lecturerId, 'role' => $role,
                    'assigned_by' => $assignedBy, 'assigned_at' => now(), 'is_active' => true,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    /**
     * Bangun rantai jadwal → berita acara → lembar masukan → revisi untuk satu kelompok.
     *
     * @param  array<string, int>  $lecturers  peran (supervisor_1, supervisor_2, examiner_1, examiner_2) => id dosen
     * @return int id revisi
     */
    public static function seed(int $groupId, int $stageId, array $lecturers, int $studentId): int
    {
        $now = now();
        $yesterday = $now->copy()->subDay();
        $leader = $lecturers['supervisor_1'];

        $submissionId = (int) DB::table('assessment_submissions')->insertGetId([
            'ta_group_id' => $groupId, 'stage_id' => $stageId, 'status' => 'completed', 'submitted_by' => $studentId,
            'submitted_at' => $yesterday->copy()->subDays(10), 'completed_at' => $yesterday,
        ]);

        $scheduleId = (int) DB::table('assessment_schedules')->insertGetId([
            'assessment_submission_id' => $submissionId, 'exam_date' => $yesterday->toDateString(), 'start_time' => '09:00',
            'time_set_by' => $leader, 'time_set_at' => $yesterday->copy()->subDays(5),
        ]);

        $minutesFile = self::file('Berita_Acara_Sempro_TAIF-1_terisi.pdf', $leader, $groupId, $stageId, $yesterday->copy()->setTime(11, 18));
        $number = "BA-SEMPRO-G{$groupId}-".$now->format('YmdHis').random_int(10, 99);

        $minutesId = (int) DB::table('minutes_submissions')->insertGetId([
            'assessment_schedule_id' => $scheduleId, 'version' => 1, 'minutes_number' => $number,
            'outcome' => 'passed_with_revision', 'file_id' => $minutesFile, 'submitted_by' => $leader,
            'submitted_at' => $yesterday->copy()->setTime(11, 18),
        ]);

        foreach (['supervisor_2', 'examiner_1', 'examiner_2'] as $role) {
            DB::table('minutes_confirmations')->insert([
                'minutes_submission_id' => $minutesId, 'lecturer_id' => $lecturers[$role], 'lecturer_role' => $role,
                'confirmed_at' => $yesterday->copy()->setTime(12, 0),
            ]);
        }

        $resultId = (int) DB::table('assessment_results')->insertGetId([
            'assessment_schedule_id' => $scheduleId, 'outcome' => 'passed_with_revision', 'minutes_number' => $number,
            'decided_by' => $leader, 'decided_at' => $yesterday->copy()->setTime(12, 0), 'minutes_submission_id' => $minutesId,
        ]);

        foreach (self::FEEDBACK as $role => [$fileName, $time, $content]) {
            $at = $yesterday->copy()->setTimeFromTimeString($time);
            DB::table('feedback_sheets')->insert([
                'assessment_schedule_id' => $scheduleId, 'ta_group_id' => $groupId, 'lecturer_id' => $lecturers[$role],
                'lecturer_role' => $role, 'content' => $content,
                'feedback_file_id' => self::file($fileName, $lecturers[$role], $groupId, $stageId, $at),
                'status' => 'submitted', 'submitted_at' => $at, 'version' => 1,
            ]);
        }

        return (int) DB::table('revisions')->insertGetId([
            'assessment_result_id' => $resultId, 'ta_group_id' => $groupId, 'status' => 'in_progress',
            'due_date' => now('Asia/Jakarta')->addDays(3)->toDateString(), 'due_set_by' => $leader, 'due_set_at' => $now,
        ]);
    }

    private static function file(string $name, int $uploadedBy, int $groupId, int $stageId, mixed $at): int
    {
        $stored = 'demo_'.bin2hex(random_bytes(6)).'.pdf';

        return (int) DB::table('files')->insertGetId([
            'original_name' => $name, 'stored_name' => $stored, 'path' => "sample/{$stored}",
            'mime_type' => 'application/pdf', 'size' => 524288, 'checksum_sha256' => hash('sha256', $stored),
            'version' => 1, 'is_active' => true, 'uploaded_by' => $uploadedBy, 'ta_group_id' => $groupId,
            'stage_id' => $stageId, 'uploaded_at' => $at,
        ]);
    }
}
