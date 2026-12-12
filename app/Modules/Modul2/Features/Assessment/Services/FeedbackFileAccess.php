<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Services;

use App\Contracts\Modul1\Files\FileAccessResolver;
use App\Contracts\Modul1\Files\FileAction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Hak akses berkas lembar masukan (feedback_sheets.feedback_file_id): dosen pengirimnya sendiri,
 * mahasiswa anggota kelompok (yang menanggapinya pada revisi), dan BAAF. Dosen panitia lain hanya melihat
 * status kiriman, bukan isi berkasnya. Didaftarkan lewat tag modul1.file_access.
 */
final class FeedbackFileAccess implements FileAccessResolver
{
    public function resolve(int $fileId, int $userId, FileAction $action): ?bool
    {
        $sheet = DB::table('feedback_sheets')->where('feedback_file_id', $fileId)->first(['ta_group_id', 'lecturer_id']);

        if ($sheet === null) {
            return null; // bukan berkas lembar masukan
        }

        $user = User::query()->find($userId);

        if ($user === null || ! $user->is_active) {
            return false;
        }

        $groupId = (int) $sheet->ta_group_id;

        return $user->isBaaf()
            || ((int) $sheet->lecturer_id === $userId
                && DB::table('group_lecturers')->where('ta_group_id', $groupId)->where('lecturer_id', $userId)->where('is_active', true)->exists())
            || DB::table('group_members')->where('ta_group_id', $groupId)->where('student_id', $userId)->where('is_active', true)->exists();
    }
}
