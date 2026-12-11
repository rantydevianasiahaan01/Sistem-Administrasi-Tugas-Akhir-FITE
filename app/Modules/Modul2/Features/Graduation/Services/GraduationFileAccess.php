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
 * - STMS/SKL (graduation_letters.file_id): mahasiswa pemilik surat, Koordinator prodi, dan BAAF;
 * - draf STMS/SKL yang belum dikirim: hanya BAAF.
 */
final class GraduationFileAccess implements FileAccessResolver
{
    public function __construct(private readonly GroupAccessGate $gate) {}

    public function resolve(int $fileId, int $userId, FileAction $action): ?bool
    {
        $letter = DB::table('graduation_letters')->where('file_id', $fileId)->first(['student_id', 'ta_group_id']);
        $artifactGroup = $letter === null ? DB::table('final_artifacts')->where('file_id', $fileId)->value('ta_group_id') : null;

        if ($letter === null && $artifactGroup === null) {
            // Draf STMS/SKL (diunggah BAAF, belum dikirim) hanya dapat ditinjau BAAF (temuan demo 40).
            return $this->isLetterDraft($fileId) ? (bool) User::query()->find($userId)?->isBaaf() && (bool) User::query()->whereKey($userId)->value('is_active') : null;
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

    /** Berkas rangkaian draf surat LetterIssuance: "<NIM>_Umum_surat_<stms|skl>_vN.pdf" milik kelompok, diunggah BAAF. */
    private function isLetterDraft(int $fileId): bool
    {
        $file = DB::table('files')->where('id', $fileId)->first(['stored_name', 'ta_group_id', 'uploaded_by']);

        return $file !== null && $file->ta_group_id !== null
            && preg_match('/_Umum_surat_(stms|skl)_v\d+\.[A-Za-z0-9]+$/', (string) $file->stored_name) === 1
            && (bool) User::query()->find((int) $file->uploaded_by)?->isBaaf();
    }
}
