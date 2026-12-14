<?php

declare(strict_types=1);

namespace Tests\Features\Modul2\Support;

use App\Models\AccountType;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Features\Modul1\Support\Seed;

/** Data uji Ruang Ujian: kelompok dengan empat dosen dan satu jadwal terbit yang belum punya keputusan. */
final class RuangUjian
{
    /**
     * @return array{student: User, lecturers: array<string, int>, groupId: int, scheduleId: int, stageId: int}
     */
    public static function buat(): array
    {
        RevisiKelompok::sinkronkanUrutanId();

        $program = Seed::program('RU'.random_int(100, 999));
        $period = Seed::period($program);
        $student = Seed::user(AccountType::Student, $program);
        $lecturers = [];
        foreach (['supervisor_1', 'supervisor_2', 'examiner_1', 'examiner_2'] as $role) {
            $lecturers[$role] = Seed::user(AccountType::Lecturer, $program)->id;
        }

        $groupId = Seed::group($program, $period, $lecturers['supervisor_1'], ['version' => 1]);
        self::pasangDosen($groupId, $lecturers);
        $stageId = Seed::stage($program, $period, 'Seminar Proposal');

        $submissionId = (int) DB::table('assessment_submissions')->insertGetId([
            'ta_group_id' => $groupId, 'stage_id' => $stageId, 'status' => 'scheduled', 'submitted_by' => $student->id,
            'submitted_at' => now()->subDays(10),
        ]);

        $scheduleId = (int) DB::table('assessment_schedules')->insertGetId([
            'assessment_submission_id' => $submissionId, 'exam_date' => now()->toDateString(), 'start_time' => '09:00',
            'time_set_by' => $lecturers['supervisor_1'], 'time_set_at' => now()->subDays(3),
            'meeting_url' => 'https://meet.example.test/sidang', 'venue_set_by' => $lecturers['supervisor_1'], 'venue_set_at' => now()->subDays(3),
            'status' => 'published', 'published_by' => $lecturers['supervisor_1'], 'published_at' => now()->subDays(2),
        ]);

        return ['student' => $student, 'lecturers' => $lecturers, 'groupId' => $groupId, 'scheduleId' => $scheduleId, 'stageId' => $stageId];
    }

    /** Pastikan dosen kelompok tercatat pada group_lecturers (Seed::group hanya mengisi pembimbing 1). */
    public static function pasangDosen(int $groupId, array $lecturers): void
    {
        foreach ($lecturers as $role => $id) {
            if (! DB::table('group_lecturers')->where('ta_group_id', $groupId)->where('role', $role)->exists()) {
                DB::table('group_lecturers')->insert([
                    'ta_group_id' => $groupId, 'lecturer_id' => $id, 'role' => $role, 'assigned_by' => $lecturers['supervisor_1'],
                    'assigned_at' => now(), 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }
}
