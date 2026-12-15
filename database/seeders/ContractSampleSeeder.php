<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Contracts\Modul1\Fakes\SampleData as S;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Contracts\Configuration\ConfigurationSnapshotBuilder;
use Database\Seeders\Concerns\ResetsIdentitySequences;
use DateTimeImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Skenario contoh Spesifikasi Kontrak §5.3 di database asli, dengan id yang SAMA
 * dengan App\Contracts\Modul1\Fakes\SampleData (satu sumber id). Dipakai implementasi
 * asli Modul 1 dan tes integrasi Modul 2.
 *
 * Hanya untuk local/testing. Membutuhkan RoleSeeder dan StudyProgramSeeder.
 * Tidak dijalankan ulang bila data contoh sudah ada (kosongkan database lewat
 * `cd schema && npm run db:migrate:undo:all && npm run db:migrate`).
 *
 * Tanggal jendela timeline ditulis relatif terhadap hari seeding (lihat
 * SampleData::windowDates); seed ulang bila fase jendela sudah bergeser.
 * Kata sandi semua akun: password
 */
class ContractSampleSeeder extends Seeder
{
    use ResetsIdentitySequences;

    /** Tabel yang diisi dengan id eksplisit (M21). */
    private const TABLES = [
        'academic_periods', 'rooms', 'users', 'coordinator_account_holders', 'program_configurations',
        'stages', 'stage_approval_steps', 'required_documents', 'timeline_activities',
        'assessment_components', 'component_assessor_shares', 'grade_scales', 'result_classifications',
        'ta_registrations', 'ta_groups', 'group_members', 'title_proposals', 'group_lecturers', 'files',
        'guidance_schedules', 'minutes_of_meetings', 'document_submissions', 'similarity_checks',
    ];

    /** GroupRole kontrak → nilai group_lecturers.role di skema. */
    private const LECTURER_ROLE = ['primary' => 'supervisor_1', 'secondary' => 'supervisor_2'];

    private DateTimeImmutable $now;

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('ContractSampleSeeder hanya untuk APP_ENV=local/testing. Dilewati.');

            return;
        }

        if (DB::table('users')->where('id', S::M1)->exists() || DB::table('ta_groups')->where('id', 1)->exists()) {
            $this->command?->warn('Data contoh kontrak sudah ada (user id 1 / kelompok id 1). Dilewati.');

            return;
        }

        $this->now = new DateTimeImmutable;

        DB::transaction(function () {
            $this->masterData();
            $this->users();
            $this->configuration();
            $this->grading();
            $this->registrationsAndGroups();
            $this->guidance();
            $this->documents();
            $this->resetIdentitySequences(self::TABLES);
        });

        $this->command?->info('Data contoh kontrak (TAIF-1..TAIF-4) siap. Kata sandi semua akun: password');
    }

    private function masterData(): void
    {
        $this->insert('academic_periods', [
            ['id' => S::PERIOD_ID, 'study_program_id' => S::STUDY_PROGRAM_ID, 'name' => '2026/2027', 'semester' => 'odd',
                'start_date' => '2026-08-17', 'end_date' => '2027-01-31', 'status' => 'active'],
            ['id' => 2, 'study_program_id' => S::STUDY_PROGRAM_ID, 'name' => '2025/2026', 'semester' => 'even',
                'start_date' => '2026-02-02', 'end_date' => '2026-07-31', 'status' => 'inactive'],
        ]);

        $this->insert('rooms', [
            ['id' => 1, 'name' => 'GD 511', 'location' => 'Gedung 5 Lantai 1', 'capacity' => 30, 'is_active' => true],
            ['id' => 2, 'name' => 'GD 512', 'location' => 'Gedung 5 Lantai 1', 'capacity' => 30, 'is_active' => true],
            ['id' => 3, 'name' => 'Lab Rekayasa Perangkat Lunak', 'location' => 'Gedung 9 Lantai 2', 'capacity' => 20, 'is_active' => true],
            ['id' => 4, 'name' => 'GD 711 (renovasi)', 'location' => 'Gedung 7 Lantai 1', 'capacity' => 40, 'is_active' => false],
        ]);
    }

    private function users(): void
    {
        $password = Hash::make('password');
        $type = static fn (int $id): AccountType => match (true) {
            $id === S::K1 => AccountType::Coordinator,
            $id === S::B1 => AccountType::Baaf,
            in_array($id, S::LECTURERS, true) => AccountType::Lecturer,
            default => AccountType::Student,
        };

        $rows = [];
        foreach (S::USERS as $id => $u) {
            $t = $type($id);
            $rows[] = [
                // NIM mahasiswa memakai huruf kapital (mis. 11S22001) sama seperti akun yang dibuat BAAF (revisi 9 Des 2026).
                'id' => $id, 'username' => $t === AccountType::Student ? strtoupper($u['username']) : $u['username'], 'name' => $u['name'], 'account_type' => $t->value,
                'password' => $password, 'study_program_id' => $t === AccountType::Baaf ? null : S::STUDY_PROGRAM_ID,
                'class' => $t === AccountType::Student ? 'IF-22' : null,
                'is_active' => true, 'must_change_password' => false,
            ];
        }
        $this->insert('users', $rows);

        foreach (User::query()->whereIn('id', array_keys(S::USERS))->get() as $user) {
            $user->assignRole($user->account_type->roleName());
        }

        $this->insert('coordinator_account_holders', [[
            'id' => 1, 'coordinator_user_id' => S::K1, 'lecturer_id' => S::D4,
            'started_at' => '2026-08-17', 'ended_at' => null, 'assigned_by' => S::B1,
        ]]);
    }

    private function configuration(): void
    {
        $this->insert('program_configurations', [[
            'id' => 1, 'study_program_id' => S::STUDY_PROGRAM_ID, 'academic_period_id' => S::PERIOD_ID, 'version' => 1,
            'parameters' => json_encode(S::PARAMETERS),
        ]]);

        $stages = [
            S::STAGE_SEMPRO => ['Seminar Proposal', 1, 'ta_1'],
            S::STAGE_SIDANG => ['Sidang TA-II', 2, 'ta_2'],
        ];
        foreach ($stages as $id => [$name, $order, $phase]) {
            $this->insert('stages', [[
                'id' => $id, 'study_program_id' => S::STUDY_PROGRAM_ID, 'academic_period_id' => S::PERIOD_ID,
                'name' => $name, 'order' => $order, 'phase' => $phase, 'mode' => 'approval_chain', 'is_active' => true,
            ]]);
            $this->insert('stage_approval_steps', [
                ['id' => $id * 10 + 1, 'stage_id' => $id, 'step_order' => 1, 'approver_role' => 'supervisor'],
                ['id' => $id * 10 + 2, 'stage_id' => $id, 'step_order' => 2, 'approver_role' => 'coordinator'],
            ]);
        }

        foreach (S::REQUIRED_DOCUMENTS as $stageId => $docs) {
            foreach ($docs as [$docId, $name, $formats, $maxMb, $scope, $turnitin, $genai]) {
                $this->insert('required_documents', [[
                    'id' => $docId, 'stage_id' => $stageId, 'name' => $name, 'allowed_formats' => implode(',', $formats),
                    'max_size_mb' => $maxMb, 'scope' => $scope, 'is_required' => true,
                    'turnitin_limit' => $turnitin, 'genai_limit' => $genai, 'is_active' => true,
                ]]);
            }
        }

        foreach (S::ACTIVITIES as $stageId => $activities) {
            $d = S::windowDates($stageId);
            foreach ($activities as [$activityId, $name, $type, $week]) {
                $this->insert('timeline_activities', [[
                    'id' => $activityId, 'academic_period_id' => S::PERIOD_ID, 'stage_id' => $stageId,
                    'activity_type' => $type, 'name' => $name, 'week_number' => $week,
                    'normal_open_at' => $d['normalOpen'], 'normal_close_at' => $d['normalClose'],
                    'extra_open_at' => $d['extraOpen'], 'extra_close_at' => $d['extraClose'],
                ]]);
            }
        }
    }

    /** Sama dengan FakeConfigurationReader: komponen 1–2 (ta_1) dan 3–4 (ta_2). */
    private function grading(): void
    {
        $base = ['study_program_id' => S::STUDY_PROGRAM_ID, 'academic_period_id' => S::PERIOD_ID];

        foreach (['ta_1' => 1, 'ta_2' => 3] as $phase => $id) {
            $this->insert('assessment_components', [
                $base + ['id' => $id, 'phase' => $phase, 'parent_id' => null, 'name' => 'Nilai Pembimbing', 'weight' => 40,
                    'responsible_role' => 'supervisor', 'rubric' => json_encode([
                        ['label' => 'Proses bimbingan', 'description' => null, 'max_score' => 50],
                        ['label' => 'Kualitas dokumen', 'description' => null, 'max_score' => 50],
                    ])],
                $base + ['id' => $id + 1, 'phase' => $phase, 'parent_id' => null, 'name' => 'Nilai Penguji', 'weight' => 60,
                    'responsible_role' => 'examiner_1', 'rubric' => json_encode([
                        ['label' => 'Presentasi', 'description' => null, 'max_score' => 40],
                        ['label' => 'Penguasaan materi', 'description' => null, 'max_score' => 60],
                    ])],
            ]);
            DB::table('component_assessor_shares')->insert([
                ['id' => $id * 10 + 1, 'assessment_component_id' => $id, 'assessor_role' => 'supervisor', 'share' => 100],
                ['id' => ($id + 1) * 10 + 1, 'assessment_component_id' => $id + 1, 'assessor_role' => 'examiner_1', 'share' => 50],
                ['id' => ($id + 1) * 10 + 2, 'assessment_component_id' => $id + 1, 'assessor_role' => 'examiner_2', 'share' => 50],
            ]);
        }

        $bands = [
            ['A', 4.0, 81, 100, false, false], ['AB', 3.5, 76, 80.99, false, false], ['B', 3.0, 71, 75.99, false, false],
            ['BC', 2.5, 66, 70.99, true, false], ['C', 2.0, 56, 65.99, false, true], ['D', 1.0, 41, 55.99, false, false],
            ['E', 0.0, 0, 40.99, false, false],
        ];
        foreach ($bands as $i => [$letter, $gp, $min, $max, $minPass, $maxExtra]) {
            $this->insert('grade_scales', [$base + [
                'id' => $i + 1, 'letter' => $letter, 'grade_point' => $gp, 'min_score' => $min, 'max_score' => $max,
                'is_min_pass' => $minPass, 'is_max_extra_window' => $maxExtra,
            ]]);
        }

        $this->insert('result_classifications', [
            $base + ['id' => 1, 'name' => 'Lulus tanpa revisi', 'description' => null, 'order' => 1],
            $base + ['id' => 2, 'name' => 'Lulus dengan revisi', 'description' => 'Revisi diselesaikan sebelum tenggat.', 'order' => 2],
            $base + ['id' => 3, 'name' => 'Tidak lulus', 'description' => 'Mengulang tahap pada periode berikutnya.', 'order' => 3],
        ]);
    }

    private function registrationsAndGroups(): void
    {
        $snapshot = $this->snapshot();

        foreach (S::GROUPS as $groupId => $g) {
            foreach ($g['members'] as $studentId) {
                $this->insert('ta_registrations', [[
                    'id' => $studentId, 'student_id' => $studentId, 'academic_period_id' => S::PERIOD_ID,
                    'status' => 'eligible', 'submitted_at' => '2026-08-25 09:00:00',
                    'decided_by' => S::K1, 'decided_at' => '2026-08-27 10:00:00',
                ]]);
            }

            $this->insert('ta_groups', [[
                'id' => $groupId, 'study_program_id' => S::STUDY_PROGRAM_ID, 'academic_period_id' => S::PERIOD_ID,
                'name' => $g['name'], 'sequence_number' => $groupId, 'official_code' => $g['code'],
                'current_title' => $g['title'], 'room_stage' => $g['room'],
                'config_version' => $snapshot['version'], 'config_snapshot' => json_encode($snapshot),
                'is_published' => $g['published'], 'published_at' => $g['published'] ? '2026-09-01 08:00:00' : null,
                'created_by' => S::K1,
            ]]);

            foreach ($g['members'] as $i => $studentId) {
                $this->insert('group_members', [[
                    'id' => $studentId, 'ta_group_id' => $groupId, 'student_id' => $studentId,
                    'ta_registration_id' => $studentId, 'is_active' => true, 'joined_at' => '2026-08-30 09:00:00',
                ]], timestamps: false);
            }

            if ($g['title'] !== null) {
                $this->insert('title_proposals', [[
                    'id' => $groupId, 'ta_group_id' => $groupId, 'title' => $g['title'],
                    'description' => 'Usulan judul contoh untuk skenario kontrak.', 'field' => 'Rekayasa Perangkat Lunak',
                    'status' => 'approved', 'submitted_by' => $g['members'][0], 'submitted_at' => '2026-09-03 09:00:00',
                    'selected_by' => $g['primary'], 'selected_at' => '2026-09-05 09:00:00',
                    'validated_by' => S::K1, 'validated_at' => '2026-09-06 09:00:00',
                ]]);
            }

            $lecturers = [
                [$g['primary'], self::LECTURER_ROLE['primary']],
                [$g['secondary'], self::LECTURER_ROLE['secondary']],
            ];
            if ($g['examiners'] !== null) {
                $lecturers[] = [$g['examiners'][0], 'examiner_1'];
                $lecturers[] = [$g['examiners'][1], 'examiner_2'];
            }
            foreach ($lecturers as $i => [$lecturerId, $role]) {
                $this->insert('group_lecturers', [[
                    'id' => $groupId * 10 + $i + 1, 'ta_group_id' => $groupId, 'lecturer_id' => $lecturerId, 'role' => $role,
                    'source_proposal_id' => $g['title'] !== null && $i === 0 ? $groupId : null,
                    'assigned_by' => S::K1, 'assigned_at' => '2026-09-01 08:00:00', 'is_active' => true,
                ]]);
            }
        }
    }

    /**
     * Snapshot dibentuk oleh ConfigurationSnapshotBuilder asli agar cocok dengan
     * SnapshotConfigurationReader. Bagian grading diisi dari tabel yang sama selama
     * fitur Grading (GradingConfigReader, Sprint 5) belum terpasang.
     *
     * @return array<string, mixed>
     */
    private function snapshot(): array
    {
        $snapshot = app(ConfigurationSnapshotBuilder::class)->current(S::STUDY_PROGRAM_ID, S::PERIOD_ID)->snapshot;

        if (($snapshot['assessment_components'] ?? []) === []) {
            $shares = DB::table('component_assessor_shares')->get()->groupBy('assessment_component_id');
            $snapshot['assessment_components'] = DB::table('assessment_components')->orderBy('id')->get()
                ->map(fn ($c) => [
                    'id' => $c->id, 'parent_id' => $c->parent_id, 'phase' => $c->phase, 'name' => $c->name,
                    'weight' => (float) $c->weight, 'responsible_role' => $c->responsible_role,
                    'assessor_shares' => ($shares[$c->id] ?? collect())
                        ->map(fn ($s) => ['assessor_role' => $s->assessor_role, 'share' => (float) $s->share])->values()->all(),
                    'rubric' => json_decode((string) $c->rubric, true) ?? [],
                ])->all();
            $snapshot['grade_scales'] = DB::table('grade_scales')->orderBy('id')->get()
                ->map(fn ($g) => [
                    'letter' => $g->letter, 'grade_point' => (float) $g->grade_point, 'min_score' => (float) $g->min_score,
                    'max_score' => (float) $g->max_score, 'is_min_pass' => (bool) $g->is_min_pass,
                    'is_max_extra_window' => (bool) $g->is_max_extra_window,
                ])->all();
            $snapshot['result_classifications'] = DB::table('result_classifications')->orderBy('order')->get()
                ->map(fn ($r) => ['id' => $r->id, 'name' => $r->name, 'description' => $r->description, 'order' => $r->order])->all();
        }

        return $snapshot;
    }

    /** Bimbingan tervalidasi: jadwal terkonfirmasi + MoM disetujui pembimbing utama. */
    private function guidance(): void
    {
        foreach (S::GROUPS as $groupId => $g) {
            for ($n = 1; $n <= $g['guidance']; $n++) {
                $id = $groupId * 100 + $n;
                $date = (new DateTimeImmutable('2026-09-07'))->modify('+'.($n - 1).' week');
                $fileId = 1000 + $groupId * 20 + $n;

                $this->file($fileId, $g['members'][0], $groupId, null, "MoM_{$g['code']}_{$n}.pdf", 'mom', $n);
                $this->insert('guidance_schedules', [[
                    'id' => $id, 'ta_group_id' => $groupId, 'requested_by' => $g['members'][0], 'lecturer_id' => $g['primary'],
                    'scheduled_at' => $date->format('Y-m-d').' 10:00:00', 'mode' => 'offline', 'location_or_link' => 'GD 511',
                    'agenda' => "Bimbingan ke-$n", 'status' => 'confirmed', 'proposed_at' => $date->modify('-2 days')->format('Y-m-d').' 09:00:00',
                    'confirmed_at' => $date->modify('-1 day')->format('Y-m-d').' 09:00:00',
                ]]);
                $this->insert('minutes_of_meetings', [[
                    'id' => $id, 'ta_group_id' => $groupId, 'guidance_schedule_id' => $id, 'week_number' => $n + 3,
                    'sequence_number' => $n, 'meeting_date' => $date->format('Y-m-d'), 'start_time' => '10:00', 'end_time' => '11:00',
                    'place_mode' => 'Luring · GD 511', 'file_id' => $fileId, 'status' => 'approved', 'submitted_by' => $g['members'][0],
                    'approved_by' => $g['primary'], 'approved_at' => $date->format('Y-m-d').' 15:00:00',
                    // Validasi berjenjang (prototipe v6): MoM contoh sudah divalidasi Koordinator TA sehari kemudian.
                    'validated_by' => S::K1, 'validated_at' => $date->modify('+1 day')->format('Y-m-d').' 10:00:00',
                ]]);
                // Kehadiran: semua anggota hadir + Pembimbing Utama sebagai narasumber (bimbingan valid per mahasiswa, FR-M04-05).
                $this->insert('mom_attendances', [
                    ...array_map(fn (int $m) => ['mom_id' => $id, 'user_id' => $m, 'participant_type' => 'member', 'attendance_status' => 'present'], $g['members']),
                    ['mom_id' => $id, 'user_id' => $g['primary'], 'participant_type' => 'lecturer', 'attendance_status' => 'present'],
                ], timestamps: false);
            }
            // Satu LA mingguan tervalidasi Koordinator TA untuk kelompok yang bimbingannya mencukupi (syarat kesiapan maju
            // minimal 1 LA, 13 Des 2026; menggantikan formulir bimbingan).
            if ($g['guidance'] >= 8) {
                $fileId = 6000 + $groupId;
                $this->file($fileId, $g['members'][0], $groupId, null, "LA_{$g['code']}_1.pdf", 'la', 1);
                $this->insert('weekly_activity_reports', [[
                    'ta_group_id' => $groupId, 'week_number' => 4, 'period_start' => '2026-09-07', 'period_end' => '2026-09-13',
                    'file_id' => $fileId, 'status' => 'approved', 'submitted_by' => $g['members'][0], 'submitted_at' => '2026-09-11 10:00:00',
                    'approved_by' => $g['primary'], 'approved_at' => '2026-09-12 10:00:00', 'validated_by' => S::K1, 'validated_at' => '2026-09-13 10:00:00',
                ]]);
            }
        }
    }

    /** Sama dengan FakeDocumentReader: TAIF-1/4 disetujui, TAIF-2 menunggu review, TAIF-3 belum unggah. */
    private function documents(): void
    {
        foreach (S::GROUPS as $groupId => $g) {
            foreach (S::REQUIRED_DOCUMENTS as $stageId => $docs) {
                foreach ($docs as [$docId, $name, , , $scope, $turnitin]) {
                    $hasSimilarity = $turnitin !== null;
                    $status = match ($groupId) {
                        3 => 'not_uploaded',
                        2 => $hasSimilarity ? 'pending_review' : 'approved',
                        default => 'approved',
                    };
                    $uploaded = $status !== 'not_uploaded';
                    $fileId = S::documentFileId($groupId, $docId);
                    if ($uploaded) {
                        $this->file($fileId, $g['members'][0], $groupId, $stageId, "{$name}.pdf", 'dokumen', 1);
                    }

                    $students = $scope === 'per_student' ? $g['members'] : [null];
                    foreach ($students as $studentId) {
                        $submissionId = 3000 + $groupId * 100 + $docId * 10 + ($studentId ?? 0);
                        $this->insert('document_submissions', [[
                            'id' => $submissionId, 'ta_group_id' => $groupId, 'required_document_id' => $docId,
                            'student_id' => $studentId, 'file_id' => $uploaded ? $fileId : null, 'status' => $status,
                        ]]);

                        if ($hasSimilarity && $uploaded) {
                            $this->similarity($groupId, $stageId, $docId, $submissionId, $g['members'][0]);
                        }
                    }
                }
            }
        }
    }

    private function similarity(int $groupId, int $stageId, int $docId, int $submissionId, int $uploader): void
    {
        $pending = $groupId === 2;
        $turnitinFile = S::proofFileId('turnitin', $groupId, $docId);
        $genaiFile = S::proofFileId('genai', $groupId, $docId);
        $this->file($turnitinFile, $uploader, $groupId, $stageId, 'Bukti_Turnitin.pdf', 'turnitin', 1);
        $this->file($genaiFile, $uploader, $groupId, $stageId, 'Bukti_GenAI.pdf', 'genai', 1);

        $this->insert('similarity_checks', [[
            'id' => $groupId * 10 + $docId, 'ta_group_id' => $groupId, 'study_program_id' => S::STUDY_PROGRAM_ID,
            'stage_id' => $stageId, 'document_submission_id' => $submissionId,
            'turnitin_percent' => $pending ? 18.0 : 12.5, 'turnitin_proof_file_id' => $turnitinFile,
            'genai_percent' => $pending ? 6.0 : 4.0, 'genai_proof_file_id' => $genaiFile,
            'status' => $pending ? 'pending' : 'passed',
            'turnitin_passed' => $pending ? null : true, 'genai_passed' => $pending ? null : true,
            // validator_account_type NOT NULL DEFAULT 'coordinator' (bagian FK komposit validator).
            'validated_by' => $pending ? null : S::K1, 'validator_account_type' => 'coordinator',
            'validated_at' => $pending ? null : '2026-11-20 10:00:00',
        ]]);
    }

    private function file(int $id, int $uploadedBy, int $groupId, ?int $stageId, string $original, string $kind, int $version): void
    {
        if (DB::table('files')->where('id', $id)->exists()) {
            return;
        }

        $stored = S::loginOf($uploadedBy).'_'.($stageId ?? 0)."_{$kind}_v{$version}_{$id}.pdf";
        $this->insert('files', [[
            'id' => $id, 'original_name' => $original, 'stored_name' => $stored, 'path' => "sample/{$stored}",
            'mime_type' => 'application/pdf', 'size' => 524288, 'checksum_sha256' => hash('sha256', "sample-file-$id"),
            'version' => $version, 'is_active' => true, 'uploaded_by' => $uploadedBy,
            'ta_group_id' => $groupId, 'stage_id' => $stageId, 'uploaded_at' => '2026-11-15 10:00:00',
        ]]);
    }

    /** @param list<array<string, mixed>> $rows */
    private function insert(string $table, array $rows, bool $timestamps = true): void
    {
        if ($timestamps) {
            $rows = array_map(fn (array $r) => $r + ['created_at' => $this->now, 'updated_at' => $this->now], $rows);
        }

        DB::table($table)->insert($rows);
    }
}
