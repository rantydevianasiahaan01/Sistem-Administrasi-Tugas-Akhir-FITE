<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Services;

use App\Contracts\Modul1\Files\FileAccessResolver;
use App\Contracts\Modul1\Files\FileAction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Hak lihat/unduh template dokumen wajib (required_documents.template_file_id): pengguna aktif dari prodi tahap
 * tersebut (mahasiswa, dosen, Koordinator) dan BAAF.
 */
final class RequiredDocumentTemplateFileAccess implements FileAccessResolver
{
    public function resolve(int $fileId, int $userId, FileAction $action): ?bool
    {
        $programId = DB::table('required_documents as r')->join('stages as s', 's.id', '=', 'r.stage_id')
            ->where('r.template_file_id', $fileId)->value('s.study_program_id');
        if ($programId === null) {
            return null;
        }
        $user = User::query()->find($userId);
        if ($user === null || ! $user->is_active) {
            return false;
        }

        return $user->isBaaf() || (int) $user->study_program_id === (int) $programId;
    }
}
