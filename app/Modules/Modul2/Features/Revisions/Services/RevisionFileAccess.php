<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Revisions\Services;

use App\Contracts\Modul1\Files\FileAccessResolver;
use App\Contracts\Modul1\Files\FileAction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Hak akses berkas revisi kiriman mahasiswa (revision_submissions.file_id): dosen aktif kelompok
 * (pembimbing dan penguji yang menyetujui revisi), anggota kelompok, dan BAAF.
 * Didaftarkan lewat tag modul1.file_access.
 */
final class RevisionFileAccess implements FileAccessResolver
{
    public function resolve(int $fileId, int $userId, FileAction $action): ?bool
    {
        $groupId = DB::table('revision_submissions as s')
            ->join('revisions as r', 'r.id', '=', 's.revision_id')
            ->where('s.file_id', $fileId)
            ->value('r.ta_group_id');

        if ($groupId === null) {
            return null; // bukan berkas revisi
        }

        $user = User::query()->find($userId);

        if ($user === null || ! $user->is_active) {
            return false;
        }

        // Dosen penilai = pemilik lembar feedback terkirim pada kelompok ini (sama dengan RevisionWorkspace::lecturerRole),
        // atau dosen aktif kelompok di Modul 1.
        return $user->isBaaf()
            || DB::table('feedback_sheets')->where('ta_group_id', $groupId)->where('lecturer_id', $userId)->where('status', 'submitted')->exists()
            || DB::table('group_lecturers')->where('ta_group_id', $groupId)->where('lecturer_id', $userId)->where('is_active', true)->exists()
            || DB::table('group_members')->where('ta_group_id', $groupId)->where('student_id', $userId)->where('is_active', true)->exists();
    }
}
