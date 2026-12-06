<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Services;

use App\Modules\Modul2\Features\Assessment\Data\AttendanceSheet as AttendanceSheetData;
use App\Modules\Modul2\Features\Assessment\Data\FeedbackSheet as FeedbackSheetData;
use App\Modules\Modul2\Features\Assessment\Data\FeedbackSheetStatus;
use App\Modules\Modul2\Features\Assessment\Models\AttendanceSheet;
use App\Modules\Modul2\Features\Assessment\Models\FeedbackSheet;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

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
}
