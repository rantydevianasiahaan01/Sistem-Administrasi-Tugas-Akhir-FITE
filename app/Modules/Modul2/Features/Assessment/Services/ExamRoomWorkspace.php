<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Services;

use App\Contracts\Modul1\Examiners\ExaminerAssignmentService;
use App\Contracts\Modul1\Fakes\SampleData;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Modules\Modul2\Features\Assessment\Data\AssessmentDecision;
use App\Modules\Modul2\Features\Assessment\Data\AttendanceSheet as AttendanceSheetData;
use App\Modules\Modul2\Features\Assessment\Data\FeedbackSheet as FeedbackSheetData;
use App\Modules\Modul2\Features\Assessment\Data\FeedbackSheetStatus;
use App\Modules\Modul2\Features\Assessment\Data\MinutesConfirmation as MinutesConfirmationData;
use App\Modules\Modul2\Features\Assessment\Data\MinutesSubmission as MinutesSubmissionData;
use App\Modules\Modul2\Features\Assessment\Models\AssessmentResult;
use App\Modules\Modul2\Features\Assessment\Models\AttendanceSheet;
use App\Modules\Modul2\Features\Assessment\Models\FeedbackSheet;
use App\Modules\Modul2\Features\Assessment\Models\MinutesConfirmation;
use App\Modules\Modul2\Features\Assessment\Models\MinutesSubmission;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Memuat dan menyimpan data halaman Ruang Ujian (M08) dari PostgreSQL.
 * Aturan unggah daftar hadir tetap di AttendanceSheetService; kelas ini hanya membaca konteks dan menyimpan hasilnya.
 */
final class ExamRoomWorkspace
{
    /** @var array<string, string> */
    public const ROLE_LABELS = [
        'supervisor_1' => 'Pembimbing 1 · Ketua Sidang',
        'supervisor_2' => 'Pembimbing 2',
        'examiner_1' => 'Penguji 1 · Ketua Penguji',
        'examiner_2' => 'Penguji 2 · Anggota Penguji',
    ];

    /** Nama peran pada tabel lembar feedback dosen lain. */
    public const FEEDBACK_LABELS = [
        'supervisor_1' => 'Pembimbing 1 (Ketua Sidang)',
        'supervisor_2' => 'Pembimbing 2',
        'examiner_1' => 'Penguji 1 (Ketua Penguji)',
        'examiner_2' => 'Penguji 2 (Anggota Penguji)',
    ];

    /** Singkatan tahap untuk nama berkas templat. */
    private const STAGE_SHORT = [
        'Seminar Proposal' => 'Sempro',
        'Sidang TA-I' => 'TA-I',
        'Seminar Hasil' => 'Semhas',
        'Sidang TA-II' => 'TA-II',
    ];

    /** Urutan baku 4 tahap asesmen pada bar tahap Ruang Ujian. */
    private const CANONICAL_STAGES = [
        'Seminar Proposal',
        'Sidang TA-I',
        'Seminar Hasil',
        'Sidang TA-II',
    ];

    /**
     * Konteks satu jadwal: kelompok, tahap, dan waktu ujian; null bila jadwal tidak ada.
     *
     * @return array{scheduleId: int, groupId: int, stageId: int, stageName: string, stageShort: string, examDate: string, closed: bool, submissionStatus: ?string, scheduleStatus: ?string}|null
     */
    public function context(int $scheduleId): ?array
    {
        if ($scheduleId <= 0 || config('modul1.contracts') === 'fake') {
            return null;
        }

        try {
            $row = DB::table('assessment_schedules as s')
                ->join('assessment_submissions as a', 'a.id', '=', 's.assessment_submission_id')
                ->join('stages as t', 't.id', '=', 'a.stage_id')
                ->where('s.id', $scheduleId)
                ->first(['s.id', 's.exam_date', 's.status as schedule_status', 'a.ta_group_id', 'a.stage_id', 'a.status as submission_status', 't.name as stage_name']);
        } catch (\Throwable) {
            return null;
        }

        if ($row === null) {
            return null;
        }

        return [
            'scheduleId' => (int) $row->id,
            'groupId' => (int) $row->ta_group_id,
            'stageId' => (int) $row->stage_id,
            'stageName' => (string) $row->stage_name,
            'stageShort' => self::STAGE_SHORT[$row->stage_name] ?? (string) $row->stage_name,
            'examDate' => (string) $row->exam_date,
            'closed' => $this->isClosed($scheduleId),
            'submissionStatus' => isset($row->submission_status) ? (string) $row->submission_status : null,
            'scheduleStatus' => isset($row->schedule_status) ? (string) $row->schedule_status : null,
        ];
    }

    /**
     * Konteks Ruang Ujian berdasarkan kelompok (sebelum/sesudah penjadwalan, atau mode simulasi).
     *
     * @return array{scheduleId: int, groupId: int, stageId: int, stageName: string, stageShort: string, examDate: string, closed: bool, submissionStatus: ?string, scheduleStatus: ?string}|null
     */
    public function groupContext(int $groupId, ?int $preferredStageId = null): ?array
    {
        if ($groupId <= 0) {
            return null;
        }

        if (config('modul1.contracts') !== 'fake') {
            try {
                $group = DB::table('ta_groups')->where('id', $groupId)->first(['id', 'study_program_id', 'academic_period_id']);
                if ($group !== null) {
                    $stageQuery = DB::table('stages')
                        ->where('study_program_id', $group->study_program_id)
                        ->where('academic_period_id', $group->academic_period_id)
                        ->where('is_active', true)->whereNull('parent_stage_id') // sub-tahap Modul 1 bukan kegiatan asesmen
                        ->whereRaw('lower(name) <> ?', ['artefak akhir']); // tahap checklist M11, bukan kegiatan asesmen

                    $stage = $preferredStageId !== null
                        ? (clone $stageQuery)->where('id', $preferredStageId)->first(['id', 'name'])
                        : null;
                    $stage ??= $stageQuery->orderBy('order')->first(['id', 'name']);

                    if ($stage !== null) {
                        $submission = DB::table('assessment_submissions')
                            ->where('ta_group_id', $groupId)
                            ->where('stage_id', $stage->id)
                            ->orderByDesc('attempt_no')
                            ->first(['id', 'status']);

                        $schedule = $submission !== null
                            ? DB::table('assessment_schedules')
                                ->where('assessment_submission_id', $submission->id)
                                ->orderByDesc('id')
                                ->first(['id', 'exam_date', 'status'])
                            : null;

                        $scheduleId = $schedule !== null ? (int) $schedule->id : 0;
                        $stageName = (string) $stage->name;

                        return [
                            'scheduleId' => $scheduleId,
                            'groupId' => $groupId,
                            'stageId' => (int) $stage->id,
                            'stageName' => $stageName,
                            'stageShort' => self::STAGE_SHORT[$stageName] ?? $stageName,
                            'examDate' => $schedule !== null ? (string) $schedule->exam_date : '',
                            'closed' => $scheduleId > 0 && $this->isClosed($scheduleId),
                            'submissionStatus' => $submission !== null ? (string) $submission->status : null,
                            'scheduleStatus' => $schedule !== null ? (string) $schedule->status : null,
                        ];
                    }
                }
            } catch (\Throwable) {
                // Fallback ke kontrak GroupAccessGate bila database tidak aktif.
            }
        }

        try {
            $summary = app(GroupAccessGate::class)->summary($groupId);
        } catch (\Throwable) {
            return null;
        }

        $stageId = $preferredStageId ?? ($summary->id === 4 ? SampleData::STAGE_SIDANG : SampleData::STAGE_SEMPRO);
        $stageName = $stageId === SampleData::STAGE_SIDANG ? 'Sidang TA-II' : 'Seminar Proposal';

        return [
            'scheduleId' => 0,
            'groupId' => $summary->id,
            'stageId' => $stageId,
            'stageName' => $stageName,
            'stageShort' => self::STAGE_SHORT[$stageName] ?? $stageName,
            'examDate' => '',
            'closed' => false,
            'submissionStatus' => null,
            'scheduleStatus' => null,
        ];
    }

    /** Peran dosen aktif pada kelompok (supervisor_1, supervisor_2, examiner_1, examiner_2); null bila bukan dosen kelompok. */
    public function roleOf(int $groupId, int $userId): ?string
    {
        if (config('modul1.contracts') !== 'fake') {
            try {
                $role = DB::table('group_lecturers')
                    ->where('ta_group_id', $groupId)->where('lecturer_id', $userId)->where('is_active', true)
                    ->value('role');

                return is_string($role) && isset(self::ROLE_LABELS[$role]) ? $role : null;
            } catch (\Throwable) {
                // Fallback ke kontrak GroupAccessGate pada pengujian tanpa tabel database.
            }
        }

        try {
            $roles = app(GroupAccessGate::class)->rolesIn($groupId, $userId);
        } catch (\Throwable) {
            return null;
        }

        foreach ($roles as $role) {
            $mapped = match ($role) {
                GroupRole::PrimarySupervisor => 'supervisor_1',
                GroupRole::SecondarySupervisor => 'supervisor_2',
                GroupRole::Examiner1 => 'examiner_1',
                GroupRole::Examiner2 => 'examiner_2',
                default => null,
            };

            if ($mapped !== null) {
                return $mapped;
            }
        }

        try {
            $assignment = app(ExaminerAssignmentService::class)->current($groupId);
            if ($assignment !== null) {
                if ($assignment->examiner1Id === $userId) {
                    return 'examiner_1';
                }
                if ($assignment->examiner2Id === $userId) {
                    return 'examiner_2';
                }
            }
        } catch (\Throwable) {
            // Abaikan bila layanan penguji belum tersedia.
        }

        return null;
    }

    /** Nama dosen aktif pada satu peran, mis. Ketua Sidang (supervisor_1). */
    public function lecturerName(int $groupId, string $role): ?string
    {
        if (config('modul1.contracts') !== 'fake') {
            try {
                $name = DB::table('group_lecturers as g')->join('users as u', 'u.id', '=', 'g.lecturer_id')
                    ->where('g.ta_group_id', $groupId)->where('g.role', $role)->where('g.is_active', true)
                    ->value('u.name');

                return is_string($name) ? $name : null;
            } catch (\Throwable) {
                // Fallback ke kontrak GroupAccessGate.
            }
        }

        try {
            $summary = app(GroupAccessGate::class)->summary($groupId);
            $targetRole = match ($role) {
                'supervisor_1' => GroupRole::PrimarySupervisor,
                'supervisor_2' => GroupRole::SecondarySupervisor,
                'examiner_1' => GroupRole::Examiner1,
                'examiner_2' => GroupRole::Examiner2,
                default => null,
            };

            foreach ($summary->lecturers as $lecturer) {
                if ($lecturer->role === $targetRole) {
                    return $lecturer->name;
                }
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }

    /** Sidang dianggap ditutup setelah keputusan (berita acara) tersimpan. */
    public function isClosed(int $scheduleId): bool
    {
        if ($scheduleId <= 0 || config('modul1.contracts') === 'fake') {
            return false;
        }

        return DB::table('assessment_results')->where('assessment_schedule_id', $scheduleId)->exists();
    }

    /** Tahap kelompok (4 tahap asesmen berurutan) untuk segmen tahap pada Ruang Ujian. @return list<array{id: int, name: string}> */
    public function stages(int $groupId, ?int $activeStageId = null, ?string $activeStageName = null): array
    {
        $dbStages = [];

        if (config('modul1.contracts') !== 'fake') {
            try {
                $group = DB::table('ta_groups')->where('id', $groupId)->first(['study_program_id', 'academic_period_id']);

                if ($group !== null) {
                    $dbStages = DB::table('stages')
                        ->where('study_program_id', $group->study_program_id)->where('academic_period_id', $group->academic_period_id)
                        ->where('is_active', true)->whereNull('parent_stage_id')->whereRaw('lower(name) <> ?', ['artefak akhir'])->orderBy('order')->get(['id', 'name'])
                        ->map(fn (object $row): array => ['id' => (int) $row->id, 'name' => (string) $row->name])->all();
                }
            } catch (\Throwable) {
                $dbStages = [];
            }
        }

        $byName = [];
        foreach ($dbStages as $row) {
            $byName[$row['name']] = $row['id'];
        }
        if ($activeStageId !== null && $activeStageName !== null && ! isset($byName[$activeStageName])) {
            $byName[$activeStageName] = $activeStageId;
        }

        $result = [];
        foreach (self::CANONICAL_STAGES as $idx => $name) {
            $result[] = [
                'id' => $byName[$name] ?? (-101 - $idx),
                'name' => $name,
            ];
            unset($byName[$name]);
        }

        foreach ($byName as $extraName => $extraId) {
            $result[] = ['id' => $extraId, 'name' => $extraName];
        }

        return $result;
    }

    /** Apakah kelompok sudah punya revisi dari keputusan jadwal ini. */
    public function revisionStatus(int $scheduleId): ?string
    {
        if ($scheduleId <= 0 || config('modul1.contracts') === 'fake') {
            return null;
        }

        $status = DB::table('revisions as r')->join('assessment_results as a', 'a.id', '=', 'r.assessment_result_id')
            ->where('a.assessment_schedule_id', $scheduleId)->value('r.status');

        return is_string($status) ? $status : null;
    }

    /** Versi terbaru daftar hadir beserta nama berkas dan pengunggahnya; null bila belum ada kiriman. @return array{record: AttendanceSheetData, fileName: string, uploaderName: string}|null */
    public function latestAttendance(int $scheduleId): ?array
    {
        if ($scheduleId <= 0 || config('modul1.contracts') === 'fake') {
            return null;
        }

        $model = AttendanceSheet::query()->where('assessment_schedule_id', $scheduleId)->orderByDesc('version')->first();

        if ($model === null) {
            return null;
        }

        return [
            'record' => $this->toData($model),
            'fileName' => (string) DB::table('files')->where('id', $model->file_id)->value('original_name'),
            'uploaderName' => (string) DB::table('users')->where('id', $model->uploaded_by)->value('name'),
        ];
    }

    /** Data versi terbaru untuk aturan unggah (nomor versi berikutnya). */
    public function latestAttendanceData(int $scheduleId): ?AttendanceSheetData
    {
        $model = AttendanceSheet::query()->where('assessment_schedule_id', $scheduleId)->orderByDesc('version')->first();

        return $model === null ? null : $this->toData($model);
    }

    /** Menyimpan versi baru hasil AttendanceSheetService::upload. */
    public function saveAttendance(int $scheduleId, AttendanceSheetData $sheet): AttendanceSheet
    {
        return AttendanceSheet::query()->create([
            'assessment_schedule_id' => $scheduleId,
            'version' => $sheet->version,
            'file_id' => $sheet->fileId,
            'uploaded_by' => $sheet->uploadedBy,
            'uploaded_at' => $sheet->uploadedAt,
        ]);
    }

    /** Versi terkirim terbaru milik satu dosen pada jadwal ini (untuk aturan versi dan tampilan). */
    public function latestFeedbackData(int $scheduleId, int $lecturerId): ?FeedbackSheetData
    {
        if ($scheduleId <= 0 || config('modul1.contracts') === 'fake') {
            return null;
        }

        $model = FeedbackSheet::query()
            ->where('assessment_schedule_id', $scheduleId)->where('lecturer_id', $lecturerId)->where('status', FeedbackSheetStatus::Submitted)
            ->orderByDesc('version')->first();

        return $model === null ? null : $this->feedbackToData($model);
    }

    /**
     * Kiriman terakhir setiap dosen kelompok pada jadwal ini, diurutkan penguji 1, penguji 2, pembimbing 1, pembimbing 2.
     *
     * @return list<array{role: string, label: string, lecturerId: int, name: string, record: FeedbackSheetData|null, fileName: string|null, sheetId: int|null}>
     */
    public function feedbackOverview(int $groupId, int $scheduleId): array
    {
        if ($scheduleId <= 0 || config('modul1.contracts') === 'fake') {
            return [];
        }

        $rows = [];

        foreach (['examiner_1', 'examiner_2', 'supervisor_1', 'supervisor_2'] as $role) {
            $lecturerId = DB::table('group_lecturers')->where('ta_group_id', $groupId)->where('role', $role)->where('is_active', true)->value('lecturer_id');

            if ($lecturerId === null) {
                continue;
            }

            $model = FeedbackSheet::query()
                ->where('assessment_schedule_id', $scheduleId)->where('lecturer_id', $lecturerId)->where('status', FeedbackSheetStatus::Submitted)
                ->orderByDesc('version')->first();

            $rows[] = [
                'role' => $role,
                'label' => self::FEEDBACK_LABELS[$role],
                'lecturerId' => (int) $lecturerId,
                'name' => (string) DB::table('users')->where('id', $lecturerId)->value('name'),
                'record' => $model === null ? null : $this->feedbackToData($model),
                'fileName' => $model?->feedback_file_id === null ? null : (string) DB::table('files')->where('id', $model->feedback_file_id)->value('original_name'),
                'sheetId' => $model?->id,
            ];
        }

        return $rows;
    }

    /** Menyimpan versi terkirim hasil FeedbackSheetService::submit. */
    public function saveFeedback(int $scheduleId, int $groupId, FeedbackSheetData $sheet): FeedbackSheet
    {
        return FeedbackSheet::query()->create([
            'assessment_schedule_id' => $scheduleId,
            'ta_group_id' => $groupId,
            'lecturer_id' => $sheet->lecturerId,
            'lecturer_role' => $sheet->lecturerRole,
            'content' => $sheet->content,
            'feedback_file_id' => $sheet->feedbackFileId,
            'status' => $sheet->status,
            'submitted_at' => $sheet->submittedAt,
            'version' => $sheet->version,
        ]);
    }

    /** Hanya lingkungan lokal/pengujian: hapus kiriman agar demo dapat diulang. */
    public function resetFeedback(int $scheduleId, int $lecturerId): void
    {
        FeedbackSheet::query()->where('assessment_schedule_id', $scheduleId)->where('lecturer_id', $lecturerId)->delete();
    }

    /** Hanya lingkungan lokal/pengujian: hapus kiriman agar demo dapat diulang. */
    public function resetAttendance(int $scheduleId): void
    {
        AttendanceSheet::query()->where('assessment_schedule_id', $scheduleId)->delete();
    }

    private function toData(AttendanceSheet $model): AttendanceSheetData
    {
        return new AttendanceSheetData(
            version: $model->version,
            fileId: $model->file_id,
            uploadedBy: $model->uploaded_by,
            uploadedAt: CarbonImmutable::instance($model->uploaded_at)->toDateTimeImmutable(),
        );
    }

    private function feedbackToData(FeedbackSheet $model): FeedbackSheetData
    {
        return new FeedbackSheetData(
            lecturerId: $model->lecturer_id,
            lecturerRole: $model->lecturer_role,
            content: $model->content,
            feedbackFileId: $model->feedback_file_id,
            version: $model->version,
            status: $model->status,
            submittedAt: $model->submitted_at === null ? null : CarbonImmutable::instance($model->submitted_at)->toDateTimeImmutable(),
        );
    }

    /** Keputusan akhir jadwal ini, bila berita acara sudah dikonfirmasi lengkap. */
    public function decision(int $scheduleId): ?AssessmentDecision
    {
        if ($scheduleId <= 0 || config('modul1.contracts') === 'fake') {
            return null;
        }

        $result = AssessmentResult::query()->where('assessment_schedule_id', $scheduleId)->first();

        if ($result === null) {
            return null;
        }

        return new AssessmentDecision(
            minutesVersion: (int) MinutesSubmission::query()->whereKey($result->minutes_submission_id)->value('version'),
            minutesNumber: (string) $result->minutes_number,
            outcome: $result->outcome,
            decidedBy: $result->decided_by,
            decidedAt: CarbonImmutable::instance($result->decided_at)->toDateTimeImmutable(),
        );
    }

    /**
     * Berita acara terbaru beserta nama berkas, pengunggah, dan konfirmasi pada versi itu.
     *
     * @return array{id: int, record: MinutesSubmissionData, fileName: string, uploaderName: string, confirmations: list<MinutesConfirmationData>, confirmedAt: array<int, \DateTimeImmutable>}|null
     */
    public function latestMinutes(int $scheduleId): ?array
    {
        if ($scheduleId <= 0 || config('modul1.contracts') === 'fake') {
            return null;
        }

        $model = MinutesSubmission::query()->where('assessment_schedule_id', $scheduleId)->orderByDesc('version')->first();

        if ($model === null) {
            return null;
        }

        $confirmations = $model->confirmations()->get()->map(fn (MinutesConfirmation $c): MinutesConfirmationData => new MinutesConfirmationData(
            version: $model->version,
            lecturerId: $c->lecturer_id,
            lecturerRole: $c->lecturer_role,
            confirmedAt: CarbonImmutable::instance($c->confirmed_at)->toDateTimeImmutable(),
        ))->all();

        return [
            'id' => $model->id,
            'record' => $this->minutesToData($model),
            'fileName' => (string) DB::table('files')->where('id', $model->file_id)->value('original_name'),
            'uploaderName' => (string) DB::table('users')->where('id', $model->submitted_by)->value('name'),
            'confirmations' => $confirmations,
        ];
    }

    /** Nomor berita acara yang sudah dipakai jadwal ini, atau nomor berikutnya (urut per tahap, prodi, dan tahun). */
    public function minutesNumber(int $groupId, int $scheduleId, string $stageName, string $stageShort): string
    {
        if ($scheduleId <= 0 || config('modul1.contracts') === 'fake') {
            $now = CarbonImmutable::now('Asia/Jakarta');
            $romawi = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'][$now->month - 1];

            return '001/BA-'.Str::upper($stageShort)."/S1IF/{$romawi}/{$now->year}";
        }

        $existing = MinutesSubmission::query()->where('assessment_schedule_id', $scheduleId)->orderByDesc('version')->value('minutes_number');

        if (is_string($existing)) {
            return $existing;
        }

        $program = (string) DB::table('ta_groups as g')->join('study_programs as p', 'p.id', '=', 'g.study_program_id')->where('g.id', $groupId)->value('p.code');
        $now = CarbonImmutable::now('Asia/Jakarta');
        $romawi = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'][$now->month - 1];
        $kode = 'BA-'.Str::upper($stageShort);
        $sufiks = "/{$kode}/{$program}/{$romawi}/{$now->year}";

        $urut = MinutesSubmission::query()->where('minutes_number', 'like', '%/'.$kode.'/'.$program.'/%/'.$now->year)->distinct()->count('minutes_number') + 1;

        return sprintf('%03d', $urut).$sufiks;
    }

    /**
     * Peran penilai yang lembar nilainya belum terkunci. Seminar Proposal tidak memiliki nilai angka.
     *
     * @return list<string>
     */
    public function pendingAssessorRoles(string $stageName, int $scheduleId): array
    {
        if ($stageName === 'Seminar Proposal') {
            return [];
        }

        $locked = DB::table('score_sheets')->where('assessment_schedule_id', $scheduleId)->where('status', 'locked')->pluck('assessor_role')->all();

        return array_values(array_diff(array_keys(self::ROLE_LABELS), $locked));
    }

    /** Menyimpan versi berita acara baru hasil AssessmentMinutesService::submit. */
    public function saveMinutes(int $scheduleId, MinutesSubmissionData $minutes): MinutesSubmission
    {
        return MinutesSubmission::query()->create([
            'assessment_schedule_id' => $scheduleId,
            'version' => $minutes->version,
            'minutes_number' => $minutes->minutesNumber,
            'outcome' => $minutes->outcome,
            'file_id' => $minutes->fileId,
            'submitted_by' => $minutes->submittedBy,
            'submitted_at' => $minutes->submittedAt,
        ]);
    }

    /** Menyimpan konfirmasi dan, bila lengkap, keputusan akhir; mengembalikan keputusan yang tersimpan. */
    public function saveConfirmation(int $scheduleId, int $submissionId, MinutesConfirmationData $confirmation, ?AssessmentDecision $decision): ?AssessmentResult
    {
        MinutesConfirmation::query()->create([
            'minutes_submission_id' => $submissionId,
            'lecturer_id' => $confirmation->lecturerId,
            'lecturer_role' => $confirmation->lecturerRole,
            'confirmed_at' => $confirmation->confirmedAt,
        ]);

        if ($decision === null) {
            return null;
        }

        $result = AssessmentResult::query()->create([
            'assessment_schedule_id' => $scheduleId,
            'outcome' => $decision->outcome,
            'minutes_number' => $decision->minutesNumber,
            'minutes_submission_id' => $submissionId,
            'decided_by' => $decision->decidedBy,
            'decided_at' => $decision->decidedAt,
        ]);

        // Tidak Lulus dengan Seminar/Sidang Ulang: percobaan ini ditutup agar kelompok dapat mengajukan ulang (AC-F08.6-03, DEF-BB-008).
        if ($decision->outcome->requiresResubmission()) {
            $this->markRetakeRequired($scheduleId);
        }

        return $result;
    }

    private function markRetakeRequired(int $scheduleId): void
    {
        $submissionId = DB::table('assessment_schedules')->where('id', $scheduleId)->value('assessment_submission_id');
        if ($submissionId !== null) {
            DB::table('assessment_submissions')->where('id', $submissionId)
                ->update(['status' => 'retake_required', 'completed_at' => null, 'updated_at' => now()]);
        }
    }

    /**
     * Revisi yang dibuka dari keputusan jadwal ini.
     *
     * @return array{id: int, status: string, dueDate: ?string, openedAt: string}|null
     */
    public function revisionInfo(int $scheduleId): ?array
    {
        if ($scheduleId <= 0 || config('modul1.contracts') === 'fake') {
            return null;
        }

        $row = DB::table('revisions as r')->join('assessment_results as a', 'a.id', '=', 'r.assessment_result_id')
            ->where('a.assessment_schedule_id', $scheduleId)->first(['r.id', 'r.status', 'r.due_date', 'r.created_at']);

        return $row === null ? null : [
            'id' => (int) $row->id,
            'status' => (string) $row->status,
            'dueDate' => $row->due_date === null ? null : (string) $row->due_date,
            'openedAt' => (string) $row->created_at,
        ];
    }

    /** Hanya lingkungan lokal/pengujian: hapus berita acara dan konfirmasinya agar demo dapat diulang. */
    public function resetMinutes(int $scheduleId): void
    {
        DB::transaction(function () use ($scheduleId): void {
            $revisionIds = DB::table('revisions as r')->join('assessment_results as a', 'a.id', '=', 'r.assessment_result_id')
                ->where('a.assessment_schedule_id', $scheduleId)->pluck('r.id');

            if ($revisionIds->isEmpty()) {
                $submissionId = DB::table('assessment_schedules')->where('id', $scheduleId)->value('assessment_submission_id');
                if ($submissionId !== null) {
                    DB::table('assessment_submissions')->where('id', $submissionId)->where('status', 'retake_required')
                        ->update(['status' => 'scheduled', 'updated_at' => now()]);
                }
                AssessmentResult::query()->where('assessment_schedule_id', $scheduleId)->delete();
                MinutesSubmission::query()->where('assessment_schedule_id', $scheduleId)->delete();
            }
        });
    }

    private function minutesToData(MinutesSubmission $model): MinutesSubmissionData
    {
        return new MinutesSubmissionData(
            version: $model->version,
            minutesNumber: $model->minutes_number,
            outcome: $model->outcome,
            fileId: $model->file_id,
            submittedBy: $model->submitted_by,
            submittedAt: CarbonImmutable::instance($model->submitted_at)->toDateTimeImmutable(),
        );
    }
}
