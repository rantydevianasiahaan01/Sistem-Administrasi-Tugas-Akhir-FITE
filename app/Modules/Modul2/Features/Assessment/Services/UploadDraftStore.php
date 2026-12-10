<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Temuan demo M08 (14, 16, 21): unggahan Ruang Ujian yang belum dikirim disimpan sebagai draf
 * (tabel assessment_upload_drafts) agar tidak hilang saat konfirmasi dibatalkan atau halaman ditinggalkan.
 * Satu draf per jadwal, dosen, dan jenis; unggahan baru menggantikan draf lama.
 */
final class UploadDraftStore
{
    public const ATTENDANCE = 'attendance';

    public const FEEDBACK = 'feedback';

    public const MINUTES = 'minutes';

    /** @return array{fileId: int, fileName: string, outcome: ?string, savedAt: CarbonImmutable}|null */
    public function find(int $scheduleId, int $lecturerId, string $kind): ?array
    {
        if ($scheduleId <= 0) {
            return null;
        }

        $row = DB::table('assessment_upload_drafts as d')
            ->join('files as f', 'f.id', '=', 'd.file_id')
            ->where('d.assessment_schedule_id', $scheduleId)->where('d.lecturer_id', $lecturerId)->where('d.kind', $kind)
            ->first(['d.file_id', 'd.outcome', 'd.updated_at', 'f.original_name', 'f.stored_name']);

        if ($row === null) {
            return null;
        }

        return [
            'fileId' => (int) $row->file_id,
            'fileName' => (string) ($row->original_name ?: $row->stored_name),
            'outcome' => $row->outcome === null ? null : (string) $row->outcome,
            'savedAt' => CarbonImmutable::parse((string) $row->updated_at),
        ];
    }

    public function put(int $scheduleId, int $lecturerId, string $kind, int $fileId, ?string $outcome = null): void
    {
        DB::table('assessment_upload_drafts')->upsert(
            [[
                'assessment_schedule_id' => $scheduleId, 'lecturer_id' => $lecturerId, 'kind' => $kind,
                'file_id' => $fileId, 'outcome' => $outcome, 'created_at' => now(), 'updated_at' => now(),
            ]],
            ['assessment_schedule_id', 'lecturer_id', 'kind'],
            ['file_id', 'outcome', 'updated_at'],
        );
    }

    /** Simpan pilihan hasil berita acara pada draf yang sudah ada (tidak membuat draf baru). */
    public function setOutcome(int $scheduleId, int $lecturerId, ?string $outcome): void
    {
        DB::table('assessment_upload_drafts')
            ->where('assessment_schedule_id', $scheduleId)->where('lecturer_id', $lecturerId)->where('kind', self::MINUTES)
            ->update(['outcome' => $outcome, 'updated_at' => now()]);
    }

    public function forget(int $scheduleId, int $lecturerId, string $kind): void
    {
        DB::table('assessment_upload_drafts')
            ->where('assessment_schedule_id', $scheduleId)->where('lecturer_id', $lecturerId)->where('kind', $kind)
            ->delete();
    }
}
