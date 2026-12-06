<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Services;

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

    /**
     * Konteks satu jadwal: kelompok, tahap, dan waktu ujian; null bila jadwal tidak ada.
     *
     * @return array{scheduleId: int, groupId: int, stageId: int, stageName: string, stageShort: string, examDate: string, closed: bool}|null
     */
    public function context(int $scheduleId): ?array
    {
        $row = DB::table('assessment_schedules as s')
            ->join('assessment_submissions as a', 'a.id', '=', 's.assessment_submission_id')
            ->join('stages as t', 't.id', '=', 'a.stage_id')
            ->where('s.id', $scheduleId)
            ->first(['s.id', 's.exam_date', 'a.ta_group_id', 'a.stage_id', 't.name as stage_name']);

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
        ];
    }

    /** Peran dosen aktif pada kelompok (supervisor_1, supervisor_2, examiner_1, examiner_2); null bila bukan dosen kelompok. */
    public function roleOf(int $groupId, int $userId): ?string
    {
        $role = DB::table('group_lecturers')
            ->where('ta_group_id', $groupId)->where('lecturer_id', $userId)->where('is_active', true)
            ->value('role');

        return is_string($role) && isset(self::ROLE_LABELS[$role]) ? $role : null;
    }

    /** Nama dosen aktif pada satu peran, mis. Ketua Sidang (supervisor_1). */
    public function lecturerName(int $groupId, string $role): ?string
    {
        $name = DB::table('group_lecturers as g')->join('users as u', 'u.id', '=', 'g.lecturer_id')
            ->where('g.ta_group_id', $groupId)->where('g.role', $role)->where('g.is_active', true)
            ->value('u.name');

        return is_string($name) ? $name : null;
    }

    /** Sidang dianggap ditutup setelah keputusan (berita acara) tersimpan. */
    public function isClosed(int $scheduleId): bool
    {
        return DB::table('assessment_results')->where('assessment_schedule_id', $scheduleId)->exists();
    }

    /** Tahap kelompok (satu program dan periode) untuk segmen tahap, berurutan. @return list<array{id: int, name: string}> */
    public function stages(int $groupId): array
    {
        $group = DB::table('ta_groups')->where('id', $groupId)->first(['study_program_id', 'academic_period_id']);

        if ($group === null) {
            return [];
        }

        return DB::table('stages')
            ->where('study_program_id', $group->study_program_id)->where('academic_period_id', $group->academic_period_id)
            ->where('is_active', true)->orderBy('order')->get(['id', 'name'])
            ->map(fn (object $row): array => ['id' => (int) $row->id, 'name' => (string) $row->name])->all();
    }

    /** Apakah kelompok sudah punya revisi dari keputusan jadwal ini. */
    public function revisionStatus(int $scheduleId): ?string
    {
        $status = DB::table('revisions as r')->join('assessment_results as a', 'a.id', '=', 'r.assessment_result_id')
            ->where('a.assessment_schedule_id', $scheduleId)->value('r.status');

        return is_string($status) ? $status : null;
    }

    /** Versi terbaru daftar hadir beserta nama berkas dan pengunggahnya; null bila belum ada kiriman. @return array{record: AttendanceSheetData, fileName: string, uploaderName: string}|null */
    public function latestAttendance(int $scheduleId): ?array
    {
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

        return AssessmentResult::query()->create([
            'assessment_schedule_id' => $scheduleId,
            'outcome' => $decision->outcome,
            'minutes_number' => $decision->minutesNumber,
            'minutes_submission_id' => $submissionId,
            'decided_by' => $decision->decidedBy,
            'decided_at' => $decision->decidedAt,
        ]);
    }

    /**
     * Revisi yang dibuka dari keputusan jadwal ini.
     *
     * @return array{id: int, status: string, dueDate: ?string, openedAt: string}|null
     */
    public function revisionInfo(int $scheduleId): ?array
    {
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
