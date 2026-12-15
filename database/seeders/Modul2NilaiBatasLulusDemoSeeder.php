<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Nilai akhir terbit contoh di sekitar batas lulus (hanya local/testing), untuk memastikan status Lulus / Tidak lulus
 * pada halaman Nilai Akhir Koordinator TA dan halaman Nilai mahasiswa mengikuti "Huruf minimum lulus" (DEF-BB-006):
 *
 *  - TAIF-2: huruf B  (di atas BC)    → Lulus
 *  - TAIF-3: huruf C  (di bawah BC)   → Tidak lulus bila batas lulus di BC
 *  - TAIF-4: huruf BC (tepat di batas) → Lulus
 *
 * Nilai dibuat pada TA-I dan TA-II tiap anggota. Skor diambil dari tengah rentang huruf pada skala nilai prodi
 * kelompok (tabel grade_scales), sehingga tetap sesuai skala yang berlaku; huruf yang tidak ada pada skala dilewati.
 * Mahasiswa yang sudah punya nilai pada fase itu dilewati (nilai yang ada tidak pernah ditimpa).
 * Baris buatan seeder ini diberi penanda, dan dijalankan ulang akan menggantikan barisnya sendiri.
 * Batalkan dengan Modul2NilaiBatasLulusResetSeeder.
 *
 * Jalankan: php artisan db:seed --class=Modul2NilaiBatasLulusDemoSeeder
 */
class Modul2NilaiBatasLulusDemoSeeder extends Seeder
{
    /** Penanda baris buatan seeder ini, dipakai seeder pembatal. */
    public const MARKER = 'seed:nilai-di-bawah-batas-lulus';

    /** Awalan nomor berita acara buatan seeder ini. */
    public const MINUTES_PREFIX = 'BA-SEED-BATAS-';

    /**
     * @param  array<string, string>  $rencana  kode kelompok => huruf nilai
     */
    public function run(array $rencana = ['TAIF-2' => 'B', 'TAIF-3' => 'C', 'TAIF-4' => 'BC']): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        self::hapusBuatanSeeder();

        foreach ($rencana as $kode => $huruf) {
            $group = DB::table('ta_groups')->where('official_code', $kode)->first(['id', 'study_program_id', 'academic_period_id']);
            if ($group === null) {
                $this->command?->warn("Kelompok {$kode} tidak ditemukan; dilewati.");

                continue;
            }

            $band = DB::table('grade_scales')->where('study_program_id', $group->study_program_id)
                ->where('academic_period_id', $group->academic_period_id)->where('letter', $huruf)->first(['min_score', 'max_score']);
            if ($band === null) {
                $this->command?->warn("Huruf {$huruf} tidak ada pada skala nilai prodi {$kode}; dilewati.");

                continue;
            }

            $skor = round(((float) $band->min_score + (float) $band->max_score) / 2, 2);
            $koordinator = DB::table('users')->where('study_program_id', $group->study_program_id)->where('account_type', 'coordinator')->where('is_active', true)->value('id');
            $dibuat = 0;

            $this->lengkapiAsesmen($group, $skor, (int) $koordinator);

            foreach (DB::table('group_members')->where('ta_group_id', $group->id)->where('is_active', true)->pluck('student_id') as $studentId) {
                foreach (['ta_1', 'ta_2'] as $phase) {
                    if (DB::table('final_grades')->where('student_id', $studentId)->where('phase', $phase)->exists()) {
                        continue;
                    }

                    DB::table('final_grades')->insert([
                        'ta_group_id' => $group->id, 'student_id' => $studentId, 'academic_period_id' => $group->academic_period_id, 'phase' => $phase,
                        'final_score' => $skor, 'letter' => $huruf, 'status' => 'published',
                        'finalized_by' => $koordinator, 'finalized_at' => now()->subDay(), 'published_at' => now()->subDay(),
                        'decision_history' => json_encode([['action' => self::MARKER, 'at' => now()->toIso8601String()]]),
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                    $dibuat++;
                }
            }

            $this->command?->info("{$kode}: {$dibuat} nilai huruf {$huruf} (skor {$skor}). Lihat di /nilai-akhir/{$kode}.");
        }
    }

    /**
     * Lengkapi kegiatan asesmen kelompok agar halaman Nilai Akhir terbuka: semua tahap aktif (selain Artefak Akhir) diajukan,
     * dijadwalkan, dan diputuskan lulus; tahap Sidang mendapat lembar nilai terkunci semua penilai; nilai administrasi diisi.
     * Semua nilai penilai dan administrasi sama dengan $skor, sehingga nilai akhir jatuh pada huruf rencana.
     * Tahap yang sudah punya pengajuan (data asli) dilewati.
     */
    private function lengkapiAsesmen(object $group, float $skor, int $koordinator): void
    {
        $lecturers = DB::table('group_lecturers')->where('ta_group_id', $group->id)->where('is_active', true)
            ->pluck('lecturer_id', 'role')->map(fn ($id): int => (int) $id)->all();
        $ketua = $lecturers['supervisor_1'] ?? (int) DB::table('users')->where('account_type', 'lecturer')->orderBy('id')->value('id');
        $dipakai = array_values($lecturers);
        foreach (['supervisor_1', 'supervisor_2', 'examiner_1', 'examiner_2'] as $role) {
            if (! isset($lecturers[$role])) {
                $pengganti = DB::table('users')->where('account_type', 'lecturer')->whereNotIn('id', $dipakai)->orderBy('id')->value('id');
                $lecturers[$role] = (int) ($pengganti ?? $ketua);
                $dipakai[] = $lecturers[$role];
            }
        }

        $students = DB::table('group_members')->where('ta_group_id', $group->id)->where('is_active', true)->pluck('student_id')->map(fn ($id): int => (int) $id)->all();
        $submitter = (int) ($students[0] ?? 0);
        $tanda = json_encode([['action' => self::MARKER, 'at' => now()->toIso8601String()]]);

        DB::transaction(function () use ($group, $skor, $koordinator, $lecturers, $ketua, $students, $submitter, $tanda): void {
            foreach (DB::table('stages')->where('study_program_id', $group->study_program_id)->where('academic_period_id', $group->academic_period_id)
                ->where('is_active', true)->whereNull('parent_stage_id')->whereRaw('lower(name) <> ?', ['artefak akhir'])->orderBy('order')->get(['id', 'name', 'phase']) as $stage) {
                if (DB::table('assessment_submissions')->where('ta_group_id', $group->id)->where('stage_id', $stage->id)->exists()) {
                    continue;
                }

                $now = now();
                $submissionId = (int) DB::table('assessment_submissions')->insertGetId([
                    'ta_group_id' => $group->id, 'stage_id' => $stage->id, 'attempt_no' => 1, 'cycle' => 1, 'status' => 'completed',
                    'submitted_by' => $submitter, 'submitted_at' => $now->copy()->subDays(3), 'completed_at' => $now->copy()->subDays(2), 'decision_history' => $tanda,
                ]);
                $scheduleId = (int) DB::table('assessment_schedules')->insertGetId([
                    'assessment_submission_id' => $submissionId, 'exam_date' => $now->copy()->subDays(2)->toDateString(), 'start_time' => '09:00', 'end_time' => '11:00',
                    'time_set_by' => $koordinator, 'time_set_at' => $now->copy()->subDays(3), 'meeting_url' => 'https://zoom.del.ac.id',
                    'venue_set_by' => $koordinator, 'venue_set_at' => $now->copy()->subDays(3), 'status' => 'published',
                    'published_by' => $koordinator, 'published_at' => $now->copy()->subDays(3), 'decision_history' => $tanda,
                ]);

                $stored = 'seed_'.bin2hex(random_bytes(6)).'.pdf';
                $nomor = self::MINUTES_PREFIX."G{$group->id}-S{$stage->id}";
                $fileId = (int) DB::table('files')->insertGetId([
                    'original_name' => "{$nomor}.pdf", 'stored_name' => $stored, 'path' => "sample/{$stored}", 'mime_type' => 'application/pdf',
                    'size' => 524288, 'checksum_sha256' => hash('sha256', $stored), 'version' => 1, 'is_active' => true,
                    'uploaded_by' => $ketua, 'ta_group_id' => $group->id, 'stage_id' => $stage->id, 'uploaded_at' => $now,
                ]);
                $minutesId = (int) DB::table('minutes_submissions')->insertGetId([
                    'assessment_schedule_id' => $scheduleId, 'version' => 1, 'minutes_number' => $nomor, 'outcome' => 'passed_without_revision',
                    'file_id' => $fileId, 'submitted_by' => $ketua, 'submitted_at' => $now->copy()->subDays(2),
                ]);
                foreach (['supervisor_2', 'examiner_1', 'examiner_2'] as $role) {
                    DB::table('minutes_confirmations')->insert([
                        'minutes_submission_id' => $minutesId, 'lecturer_id' => $lecturers[$role], 'lecturer_role' => $role, 'confirmed_at' => $now->copy()->subDays(2),
                    ]);
                }
                DB::table('assessment_results')->insert([
                    'assessment_schedule_id' => $scheduleId, 'outcome' => 'passed_without_revision', 'minutes_number' => $nomor,
                    'decided_by' => $ketua, 'decided_at' => $now->copy()->subDays(2), 'minutes_submission_id' => $minutesId,
                ]);

                if (str_starts_with($stage->name, 'Sidang')) {
                    $this->lembarNilai($group, (string) $stage->phase, $scheduleId, $students, $lecturers, $skor, $tanda);
                }
            }

            foreach (['ta_1', 'ta_2'] as $phase) {
                $komponen = DB::table('assessment_components')->where('study_program_id', $group->study_program_id)->where('academic_period_id', $group->academic_period_id)
                    ->where('phase', $phase)->whereNull('parent_id')->where('responsible_role', 'coordinator')->orderBy('id')->value('id');
                if ($komponen === null) {
                    continue;
                }
                foreach ($students as $studentId) {
                    if (DB::table('administration_scores')->where('student_id', $studentId)->where('phase', $phase)->where('assessment_component_id', $komponen)->exists()) {
                        continue;
                    }
                    DB::table('administration_scores')->insert([
                        'ta_group_id' => $group->id, 'student_id' => $studentId, 'phase' => $phase, 'assessment_component_id' => $komponen,
                        'score' => $skor, 'entered_by' => $koordinator, 'note' => self::MARKER,
                    ]);
                }
            }
        });
    }

    /**
     * Lembar nilai terkunci tiap penilai untuk NS (defense) dan NB (supervision), seluruh butir rubrik bernilai $skor.
     *
     * @param  list<int>  $students
     * @param  array<string, int>  $lecturers
     */
    private function lembarNilai(object $group, string $phase, int $scheduleId, array $students, array $lecturers, float $skor, string $tanda): void
    {
        foreach (DB::table('assessment_components')->where('study_program_id', $group->study_program_id)->where('academic_period_id', $group->academic_period_id)
            ->where('phase', $phase)->whereNull('parent_id')->orderBy('id')->get(['id', 'responsible_role']) as $komponen) {
            if ($komponen->responsible_role === 'coordinator') {
                continue;
            }
            $jenis = $komponen->responsible_role === 'supervisor' ? 'supervision' : 'defense';
            $butir = DB::table('assessment_components')->where('parent_id', $komponen->id)->pluck('id');
            $peran = [];
            foreach (DB::table('component_assessor_shares')->where('assessment_component_id', $komponen->id)->pluck('assessor_role') as $role) {
                foreach ($role === 'supervisor' ? ['supervisor_1', 'supervisor_2'] : [$role] as $r) {
                    $peran[$r] = true;
                }
            }

            foreach ($students as $studentId) {
                foreach (array_keys($peran) as $role) {
                    if (DB::table('score_sheets')->where('assessment_schedule_id', $scheduleId)->where('student_id', $studentId)
                        ->where('assessor_role', $role)->where('component', $jenis)->exists()) {
                        continue;
                    }
                    $sheetId = (int) DB::table('score_sheets')->insertGetId([
                        'assessment_schedule_id' => $scheduleId, 'student_id' => $studentId, 'assessor_id' => $lecturers[$role], 'assessor_role' => $role,
                        'component' => $jenis, 'total_score' => $skor, 'status' => 'locked', 'submitted_at' => now()->subDays(2), 'decision_history' => $tanda,
                    ]);
                    foreach ($butir as $itemId) {
                        DB::table('score_items')->insert(['score_sheet_id' => $sheetId, 'assessment_component_id' => $itemId, 'score' => $skor]);
                    }
                }
            }
        }
    }

    /** Hapus hanya baris bertanda seeder ini; mengembalikan jumlah nilai akhir yang dihapus. */
    public static function hapusBuatanSeeder(): int
    {
        $like = '%'.self::MARKER.'%';
        $jadwal = DB::table('assessment_schedules')->whereRaw('decision_history::text like ?', [$like])->pluck('id');
        $sheets = DB::table('score_sheets')->whereRaw('decision_history::text like ?', [$like])->pluck('id');
        $minutes = DB::table('minutes_submissions')->whereIn('assessment_schedule_id', $jadwal)->where('minutes_number', 'like', self::MINUTES_PREFIX.'%');

        DB::table('score_items')->whereIn('score_sheet_id', $sheets)->delete();
        DB::table('score_sheets')->whereIn('id', $sheets)->delete();
        DB::table('administration_scores')->where('note', self::MARKER)->delete();
        DB::table('assessment_results')->whereIn('assessment_schedule_id', $jadwal)->delete();
        DB::table('minutes_confirmations')->whereIn('minutes_submission_id', (clone $minutes)->pluck('id'))->delete();
        $fileIds = (clone $minutes)->pluck('file_id');
        $minutes->delete();
        DB::table('files')->whereIn('id', $fileIds)->delete();
        $submissionIds = DB::table('assessment_schedules')->whereIn('id', $jadwal)->pluck('assessment_submission_id');
        DB::table('assessment_schedules')->whereIn('id', $jadwal)->delete();
        DB::table('assessment_submissions')->whereIn('id', $submissionIds)->whereRaw('decision_history::text like ?', [$like])->delete();

        return DB::table('final_grades')->whereRaw('decision_history::text like ?', [$like])->delete();
    }
}
