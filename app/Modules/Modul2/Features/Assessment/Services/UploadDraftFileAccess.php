<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Services;

use App\Contracts\Modul1\Files\FileAccessResolver;
use App\Contracts\Modul1\Files\FileAction;
use Illuminate\Support\Facades\DB;

/**
 * Hak akses berkas draf unggahan Ruang Ujian (assessment_upload_drafts.file_id): hanya dosen pemilik draf.
 * Setelah dikirim, berkas yang sama diatur resolver daftar hadir / feedback / berita acara.
 */
final class UploadDraftFileAccess implements FileAccessResolver
{
    public function resolve(int $fileId, int $userId, FileAction $action): ?bool
    {
        $owners = DB::table('assessment_upload_drafts')->where('file_id', $fileId)->pluck('lecturer_id');

        if ($owners->isEmpty()) {
            return null; // bukan berkas draf
        }

        return $owners->contains(fn ($id): bool => (int) $id === $userId);
    }
}
