<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Contracts\Modul1\Fakes\SampleData as S;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionStore;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Data demo alur M06 (hanya local/testing): kelompok TAIF-1 memenuhi seluruh syarat Seminar Proposal
 * tetapi BELUM mengajukan. Aman dijalankan ulang; setiap dijalankan, pengajuan demo (cache) dikosongkan.
 *
 * Butuh ContractSampleSeeder (php artisan db:seed).
 * Jalankan: php artisan db:seed --class=Modul2SubmissionDemoSeeder
 */
class Modul2SubmissionDemoSeeder extends Seeder
{
    private const GROUP_ID = 1;

    /** Username demo Pembimbing 1 TAIF-1, sesuai namanya (temuan demo M06, 10 Des 2026). */
    public const SUPERVISOR_USERNAME = 'rosni.panjaitan';

    /** Nama tampilan demo; username tetap kecuali Pembimbing 1 (lihat SUPERVISOR_USERNAME). */
    private const NAMES = [
        S::M2 => 'Yosua Hutapea',
        S::M3 => 'Grace Simanjuntak',
        S::D1 => 'Dr. Rosni Panjaitan, M.T.',
    ];

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        if (! DB::table('ta_groups')->where('id', self::GROUP_ID)->where('official_code', 'TAIF-1')->exists()) {
            $this->command?->warn('Kelompok TAIF-1 belum ada. Jalankan php artisan db:seed lebih dulu.');

            return;
        }

        DB::transaction(function (): void {
            $members = DB::table('group_members')->where('ta_group_id', self::GROUP_ID)->where('is_active', true)
                ->orderBy('student_id')->pluck('student_id')->map(fn ($id): int => (int) $id)->all();

            $this->accounts($members);
            $this->examiners();
            $this->guidance($members);
            $this->guidanceForms($members);
            $this->documents($members);
        });

        app(SubmissionStore::class)->clear();

        $this->command?->info('Demo M06 siap: TAIF-1 memenuhi syarat Seminar Proposal dan belum mengajukan. Kata sandi: password');
    }

    /** @param  list<int>  $members */
    private function accounts(array $members): void
    {
        foreach (self::NAMES as $id => $name) {
            DB::table('users')->where('id', $id)->update(['name' => $name]);
        }

        // Login Pembimbing 1 memakai nama Rosni, bukan username data contoh (rina.siregar).
        if (! DB::table('users')->where('username', self::SUPERVISOR_USERNAME)->where('id', '<>', S::D1)->exists()) {
            DB::table('users')->where('id', S::D1)->update(['username' => self::SUPERVISOR_USERNAME]);
        }

        DB::table('users')->whereIn('id', [...$members, S::D1, S::K1])->update([
            'password' => Hash::make('password'), 'must_change_password' => false, 'is_active' => true,
        ]);
    }

    private function examiners(): void
    {
        foreach (['examiner_1' => S::D3, 'examiner_2' => S::D4] as $role => $lecturerId) {
            if (DB::table('group_lecturers')->where('ta_group_id', self::GROUP_ID)->where('role', $role)->where('is_active', true)->exists()) {
                continue;
            }

            DB::table('group_lecturers')->insert([
                'ta_group_id' => self::GROUP_ID, 'lecturer_id' => $lecturerId, 'role' => $role,
                'assigned_by' => S::K1, 'assigned_at' => now(), 'is_active' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    /**
     * Delapan bimbingan valid: jadwal terkonfirmasi, MoM disetujui, seluruh anggota hadir.
     *
     * @param  list<int>  $members
     */
    private function guidance(array $members): void
    {
        $moms = fn () => DB::table('minutes_of_meetings')->where('ta_group_id', self::GROUP_ID)->where('status', 'approved');
        $sequence = (int) DB::table('minutes_of_meetings')->where('ta_group_id', self::GROUP_ID)->max('sequence_number');

        for ($i = $moms()->count(); $i < S::GUIDANCE_MINIMUM; $i++) {
            $sequence++;
            $date = now()->subWeeks(S::GUIDANCE_MINIMUM - $i);

            $scheduleId = DB::table('guidance_schedules')->insertGetId([
                'ta_group_id' => self::GROUP_ID, 'requested_by' => $members[0], 'lecturer_id' => S::D1,
                'scheduled_at' => $date, 'mode' => 'offline', 'location_or_link' => 'GD 511', 'agenda' => "Bimbingan ke-{$sequence}",
                'status' => 'confirmed', 'proposed_at' => $date->copy()->subDays(2), 'confirmed_at' => $date->copy()->subDay(),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('minutes_of_meetings')->insert([
                'ta_group_id' => self::GROUP_ID, 'guidance_schedule_id' => $scheduleId, 'week_number' => $sequence + 3,
                'sequence_number' => $sequence, 'meeting_date' => $date->toDateString(), 'start_time' => '10:00', 'end_time' => '11:00',
                'place_mode' => 'Luring · GD 511', 'file_id' => $this->file("MoM_TAIF-1_{$sequence}.pdf", $members[0], null),
                'status' => 'approved', 'submitted_by' => $members[0], 'approved_by' => S::D1, 'approved_at' => $date,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $participants = [S::D1 => 'lecturer'] + array_fill_keys($members, 'member');
        foreach ($moms()->pluck('id') as $momId) {
            foreach ($participants as $userId => $type) {
                DB::table('mom_attendances')->updateOrInsert(
                    ['mom_id' => $momId, 'user_id' => $userId],
                    ['participant_type' => $type, 'attendance_status' => 'present'],
                );
            }
        }

        // Minimal satu LA mingguan tervalidasi Koordinator TA (syarat kesiapan maju Modul 1 sejak 12 Des 2026).
        if (! DB::table('weekly_activity_reports')->where('ta_group_id', self::GROUP_ID)->where('status', 'approved')->exists()) {
            $start = now()->subWeek()->startOfWeek();
            DB::table('weekly_activity_reports')->insert([
                'ta_group_id' => self::GROUP_ID,
                'week_number' => (int) DB::table('weekly_activity_reports')->where('ta_group_id', self::GROUP_ID)->max('week_number') + 1,
                'period_start' => $start->toDateString(), 'period_end' => $start->copy()->addDays(6)->toDateString(),
                'file_id' => $this->file('LA_TAIF-1.pdf', $members[0], null), 'status' => 'approved',
                'submitted_by' => $members[0], 'submitted_at' => $start->copy()->addDays(4),
                'approved_by' => S::D1, 'approved_at' => $start->copy()->addDays(5),
                'validated_by' => S::K1, 'validated_at' => $start->copy()->addDays(6),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    /** @param  list<int>  $members */
    private function guidanceForms(array $members): void
    {
        foreach ($members as $i => $studentId) {
            $form = DB::table('guidance_forms')->where('ta_group_id', self::GROUP_ID)->where('student_id', $studentId)->where('phase', 'ta_1');
            $values = ['status' => 'approved', 'validated_by' => S::K1, 'validated_at' => now(), 'revision_note' => null, 'updated_at' => now()];

            if ($form->exists()) {
                $form->update($values);

                continue;
            }

            DB::table('guidance_forms')->insert($values + [
                'ta_group_id' => self::GROUP_ID, 'student_id' => $studentId, 'phase' => 'ta_1',
                'file_id' => $this->file('Formulir_Bimbingan_TAIF-1_TA1_'.($i + 1).'.pdf', $studentId, null), 'created_at' => now(),
            ]);
        }
    }

    /**
     * Checklist Seminar Proposal: seluruh dokumen disetujui pembimbing, Turnitin dan GenAI lulus.
     * Konfigurasi dokumen wajib berlaku per prodi, jadi kelompok lain prodi ini ikut melihat item barunya.
     *
     * @param  list<int>  $members
     */
    private function documents(array $members): void
    {
        $stageId = S::STAGE_SEMPRO;

        DB::table('required_documents')->where('stage_id', $stageId)->where('name', 'Lembar Bimbingan')
            ->update(['name' => 'Formulir bimbingan TA-I', 'updated_at' => now()]);

        foreach (['LA MoM Sempro', 'Surat Pernyataan Siap Maju', 'Slide Presentasi (EN)'] as $name) {
            if (! DB::table('required_documents')->where('stage_id', $stageId)->where('name', $name)->exists()) {
                DB::table('required_documents')->insert([
                    'stage_id' => $stageId, 'name' => $name, 'allowed_formats' => 'pdf', 'max_size_mb' => 10, 'scope' => 'per_group',
                    'is_required' => true, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        foreach (DB::table('required_documents')->where('stage_id', $stageId)->where('is_active', true)->orderBy('id')->get() as $required) {
            foreach ($required->scope === 'per_student' ? $members : [null] as $i => $studentId) {
                $key = ['ta_group_id' => self::GROUP_ID, 'required_document_id' => $required->id, 'student_id' => $studentId];
                $row = DB::table('document_submissions')->where($key)->first();
                $suffix = $studentId === null ? '' : '_'.($i + 1);
                $name = str_replace(' ', '_', $required->name)."_TAIF-1{$suffix}.pdf";
                // Berkas bawaan data contoh bernama lain (dan dipakai bersama), jadi diganti berkas bernama sesuai item.
                $fileId = DB::table('files')->where('id', $row?->file_id)->where('original_name', $name)->value('id')
                    ?? $this->file($name, $studentId ?? $members[0], $stageId);

                DB::table('document_submissions')->updateOrInsert($key, [
                    'file_id' => $fileId, 'status' => 'approved', 'updated_at' => now(),
                ] + ($row === null ? ['created_at' => now()] : []));

                if ($required->turnitin_limit !== null || $required->genai_limit !== null) {
                    $this->similarity((int) DB::table('document_submissions')->where($key)->value('id'), $stageId, $members[0]);
                }
            }
        }
    }

    private function similarity(int $submissionId, int $stageId, int $uploader): void
    {
        $existing = DB::table('similarity_checks')->where('document_submission_id', $submissionId);
        $values = [
            'status' => 'passed', 'turnitin_passed' => true, 'genai_passed' => true,
            'turnitin_percent' => 12.5, 'genai_percent' => 4.0,
            'validated_by' => S::K1, 'validator_account_type' => 'coordinator', 'validated_at' => now(), 'updated_at' => now(),
        ];

        if ($existing->exists()) {
            $existing->update($values);

            return;
        }

        DB::table('similarity_checks')->insert($values + [
            'ta_group_id' => self::GROUP_ID, 'study_program_id' => S::STUDY_PROGRAM_ID, 'stage_id' => $stageId,
            'document_submission_id' => $submissionId,
            'turnitin_proof_file_id' => $this->file('Bukti_Turnitin_TAIF-1.pdf', $uploader, $stageId),
            'genai_proof_file_id' => $this->file('Bukti_GenAI_TAIF-1.pdf', $uploader, $stageId),
            'created_at' => now(),
        ]);
    }

    private function file(string $name, int $uploadedBy, ?int $stageId): int
    {
        $stored = 'demo_'.bin2hex(random_bytes(6)).'.pdf';

        return (int) DB::table('files')->insertGetId([
            'original_name' => $name, 'stored_name' => $stored, 'path' => "sample/{$stored}",
            'mime_type' => 'application/pdf', 'size' => 524288, 'checksum_sha256' => hash('sha256', $stored),
            'version' => 1, 'is_active' => true, 'uploaded_by' => $uploadedBy, 'ta_group_id' => self::GROUP_ID,
            'stage_id' => $stageId, 'uploaded_at' => now(),
        ]);
    }
}
