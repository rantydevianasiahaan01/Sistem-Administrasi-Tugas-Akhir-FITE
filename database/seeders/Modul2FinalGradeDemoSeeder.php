<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data contoh halaman Nilai Akhir Koordinator TA (hanya local/testing):
 * 1. Komponen nilai administrasi (penanggung jawab Koordinator, bobot 15) untuk TA-I dan TA-II pada konfigurasi prodi kelompok.
 *    Bobot komponen sidang dan bimbingan disetel 40 dan 45 agar total tetap 100 (PRD §6.1: NA = 0,40·NS + 0,45·NB + 0,15·NAD).
 *    Konfigurasi ini semestinya diisi lewat Konfigurasi Prodi (Modul 1).
 * 2. Keputusan "Lulus Tanpa Perbaikan" untuk Sidang TA-II kelompok contoh bila belum ada keputusan, supaya nilai akhir dapat diproses
 *    tanpa menjalankan seluruh alur Ruang Ujian. Keputusan ini MENUTUP sidang tersebut (nilai dosen tidak bisa dibuka kuncinya lagi);
 *    batalkan dengan Modul2FinalGradeDemoResetSeeder.
 *
 * Jalankan: php artisan db:seed --class=Modul2FinalGradeDemoSeeder
 */
class Modul2FinalGradeDemoSeeder extends Seeder
{
    /** Penanda berita acara buatan seeder ini, dipakai seeder pembatal. */
    public const MINUTES_PREFIX = 'BA-DEMO-NILAI-';

    public function run(int $groupId = 1): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $group = DB::table('ta_groups')->where('id', $groupId)->first(['id', 'official_code', 'study_program_id', 'academic_period_id']);

        if ($group === null) {
            $this->command?->warn("Kelompok {$groupId} tidak ditemukan.");

            return;
        }

        self::komponenAdministrasi((int) $group->study_program_id, (int) $group->academic_period_id);
        $this->tutupSidangAkhir($group);

        $this->command?->info("Nilai Akhir contoh: /nilai-akhir/{$group->official_code} (masuk sebagai Koordinator TA prodi kelompok)");
    }

    /** Komponen administrasi per fase bila belum ada; bobot sidang 40, bimbingan 45, administrasi 15. */
    public static function komponenAdministrasi(int $studyProgramId, int $periodId): void
    {
        foreach (['ta_1', 'ta_2'] as $phase) {
            $induk = fn () => DB::table('assessment_components')->where('study_program_id', $studyProgramId)
                ->where('academic_period_id', $periodId)->where('phase', $phase)->whereNull('parent_id');

            if ($induk()->where('responsible_role', 'coordinator')->exists()) {
                continue;
            }

            DB::table('assessment_components')->insert([
                'study_program_id' => $studyProgramId, 'academic_period_id' => $periodId, 'phase' => $phase,
                'parent_id' => null, 'name' => 'Nilai Administrasi', 'weight' => 15, 'responsible_role' => 'coordinator',
            ]);

            $sidang = $induk()->whereIn('responsible_role', ['examiner_1', 'examiner_2'])->orderBy('id')->value('id');
            $bimbingan = $induk()->where('responsible_role', 'supervisor')->orderBy('id')->value('id');

            if ($sidang !== null && $bimbingan !== null && (float) $induk()->sum('weight') !== 100.0) {
                DB::table('assessment_components')->where('id', $sidang)->update(['weight' => 40]);
                DB::table('assessment_components')->where('id', $bimbingan)->update(['weight' => 45]);
            }
        }
    }

    private function tutupSidangAkhir(object $group): void
    {
        $stage = DB::table('stages')->where('study_program_id', $group->study_program_id)->where('academic_period_id', $group->academic_period_id)
            ->where('is_active', true)->orderByDesc('order')->first(['id', 'name']);
        $submission = $stage === null ? null : DB::table('assessment_submissions')->where('ta_group_id', $group->id)->where('stage_id', $stage->id)
            ->orderByDesc('attempt_no')->first(['id']);
        $schedule = $submission === null ? null : DB::table('assessment_schedules')->where('assessment_submission_id', $submission->id)->first(['id']);

        if ($schedule === null) {
            $this->command?->warn('Jadwal kegiatan terakhir belum ada. Jalankan Modul2ExamRoomDemoSeeder lebih dulu.');

            return;
        }

        if (DB::table('assessment_results')->where('assessment_schedule_id', $schedule->id)->exists()) {
            return;
        }

        $lecturers = DB::table('group_lecturers')->where('ta_group_id', $group->id)->where('is_active', true)
            ->pluck('lecturer_id', 'role')->map(fn ($id): int => (int) $id)->all();

        if (! isset($lecturers['supervisor_1'], $lecturers['supervisor_2'], $lecturers['examiner_1'], $lecturers['examiner_2'])) {
            $this->command?->warn('Kelompok belum memiliki dua pembimbing dan dua penguji; keputusan contoh tidak dibuat.');

            return;
        }

        DB::transaction(function () use ($group, $stage, $submission, $schedule, $lecturers): void {
            $now = now();
            $leader = $lecturers['supervisor_1'];
            $stored = 'demo_'.bin2hex(random_bytes(6)).'.pdf';
            $number = self::MINUTES_PREFIX."G{$group->id}-".$now->format('YmdHis');
            $version = (int) DB::table('minutes_submissions')->where('assessment_schedule_id', $schedule->id)->max('version') + 1;

            $fileId = (int) DB::table('files')->insertGetId([
                'original_name' => "Berita_Acara_{$group->official_code}_contoh.pdf", 'stored_name' => $stored, 'path' => "sample/{$stored}",
                'mime_type' => 'application/pdf', 'size' => 524288, 'checksum_sha256' => hash('sha256', $stored),
                'version' => 1, 'is_active' => true, 'uploaded_by' => $leader, 'ta_group_id' => $group->id,
                'stage_id' => $stage->id, 'uploaded_at' => $now,
            ]);

            $minutesId = (int) DB::table('minutes_submissions')->insertGetId([
                'assessment_schedule_id' => $schedule->id, 'version' => $version, 'minutes_number' => $number,
                'outcome' => 'passed_without_revision', 'file_id' => $fileId, 'submitted_by' => $leader, 'submitted_at' => $now,
            ]);

            foreach (['supervisor_2', 'examiner_1', 'examiner_2'] as $role) {
                DB::table('minutes_confirmations')->insert([
                    'minutes_submission_id' => $minutesId, 'lecturer_id' => $lecturers[$role], 'lecturer_role' => $role, 'confirmed_at' => $now,
                ]);
            }

            DB::table('assessment_results')->insert([
                'assessment_schedule_id' => $schedule->id, 'outcome' => 'passed_without_revision', 'minutes_number' => $number,
                'decided_by' => $leader, 'decided_at' => $now, 'minutes_submission_id' => $minutesId,
            ]);

            DB::table('assessment_submissions')->where('id', $submission->id)->update(['status' => 'completed', 'completed_at' => $now]);
        });

        $this->command?->warn("Keputusan contoh dibuat: {$stage->name} kelompok {$group->official_code} kini ditutup. Batalkan dengan Modul2FinalGradeDemoResetSeeder.");
    }
}
