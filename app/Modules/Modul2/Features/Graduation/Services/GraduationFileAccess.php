<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Graduation\Services;

use App\Contracts\Modul1\Files\FileAccessResolver;
use App\Contracts\Modul1\Files\FileAction;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Hak akses berkas M11 (didaftarkan lewat tag modul1.file_access):
 * - artefak akhir (final_artifacts.file_id): anggota kelompok, dosen aktif kelompok, Koordinator prodi, dan BAAF;
 * - STMS/SKL (graduation_letters.file_id): mahasiswa pemilik surat, Koordinator prodi, dan BAAF.
 */
final class GraduationFileAccess implements FileAccessResolver
{
    public function __construct(private readonly GroupAccessGate $gate) {}

    public function resolve(int $fileId, int $userId, FileAction $action): ?bool
    {
        $letter = DB::table('graduation_letters')->where('file_id', $fileId)->first(['student_id', 'ta_group_id']);
        $artifactGroup = $letter === null ? DB::table('final_artifacts')->where('file_id', $fileId)->value('ta_group_id') : null;

        if ($letter === null && $artifactGroup === null) {
            return null; // bukan berkas M11
        }

        $user = User::query()->find($userId);

        if ($user === null || ! $user->is_active) {
            return false;
        }

        if ($user->isBaaf()) {
            return true;
        }

        if ($letter !== null) {
            return (int) $letter->student_id === $userId || $this->gate->isCoordinatorOf((int) $letter->ta_group_id, $userId);
        }

        $groupId = (int) $artifactGroup;

        return $this->gate->isMember($groupId, $userId)
            || $this->gate->isCoordinatorOf($groupId, $userId)
            || DB::table('group_lecturers')->where('ta_group_id', $groupId)->where('lecturer_id', $userId)->where('is_active', true)->exists();
    }
}
