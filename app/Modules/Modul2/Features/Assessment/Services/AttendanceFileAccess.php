<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Services;

use App\Contracts\Modul1\Files\FileAccessResolver;
use App\Contracts\Modul1\Files\FileAction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Hak akses pindaian daftar hadir (attendance_sheets.file_id): dosen aktif kelompok dan BAAF.
 * Didaftarkan lewat tag modul1.file_access.
 */
final class AttendanceFileAccess implements FileAccessResolver
{
    public function resolve(int $fileId, int $userId, FileAction $action): ?bool
    {
        $groupId = DB::table('attendance_sheets as h')
            ->join('assessment_schedules as s', 's.id', '=', 'h.assessment_schedule_id')
            ->join('assessment_submissions as a', 'a.id', '=', 's.assessment_submission_id')
            ->where('h.file_id', $fileId)
            ->value('a.ta_group_id');

        if ($groupId === null) {
            return null; // bukan berkas daftar hadir
        }

        $user = User::query()->find($userId);

        if ($user === null || ! $user->is_active) {
            return false;
        }

        return $user->isBaaf() || DB::table('group_lecturers')
            ->where('ta_group_id', $groupId)->where('lecturer_id', $userId)->where('is_active', true)->exists();
    }
}
