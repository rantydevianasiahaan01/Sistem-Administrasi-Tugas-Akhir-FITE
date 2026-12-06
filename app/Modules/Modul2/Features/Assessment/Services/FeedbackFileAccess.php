<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Services;

use App\Contracts\Modul1\Files\FileAccessResolver;
use App\Contracts\Modul1\Files\FileAction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Hak akses berkas lembar masukan (feedback_sheets.feedback_file_id): dosen aktif kelompok,
 * mahasiswa anggota kelompok (yang menanggapinya pada revisi), dan BAAF. Didaftarkan lewat tag modul1.file_access.
 */
final class FeedbackFileAccess implements FileAccessResolver
{
    public function resolve(int $fileId, int $userId, FileAction $action): ?bool
    {
        $groupId = DB::table('feedback_sheets')->where('feedback_file_id', $fileId)->value('ta_group_id');

        if ($groupId === null) {
            return null; // bukan berkas lembar masukan
        }

        $user = User::query()->find($userId);

        if ($user === null || ! $user->is_active) {
            return false;
        }

        return $user->isBaaf()
            || DB::table('group_lecturers')->where('ta_group_id', $groupId)->where('lecturer_id', $userId)->where('is_active', true)->exists()
            || DB::table('group_members')->where('ta_group_id', $groupId)->where('student_id', $userId)->where('is_active', true)->exists();
    }
}
