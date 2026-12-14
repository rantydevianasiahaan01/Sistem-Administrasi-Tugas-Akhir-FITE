<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Documents\Services;

use App\Contracts\Modul1\Files\FileAccessResolver;
use App\Contracts\Modul1\Files\FileAction;
use App\Modules\Modul1\Features\Documents\Models\DocumentSubmission;
use App\Modules\Modul1\Features\Documents\Models\SimilarityCheck;

/**
 * Hak lihat/unduh berkas fitur Documents (tag modul1.file_access):
 * - berkas dokumen (document_submissions.file_id): siapa pun yang berperan di kelompok, termasuk
 *   penguji (lihat dokumen, AC5 Workspace) dan BAAF;
 * - bukti Turnitin/GenAI (similarity_checks): anggota, pembimbing, Koordinator.
 * Berkas versi lama (bukan file_id aktif) tidak dikenali di sini.
 */
final class DocumentFileAccess implements FileAccessResolver
{
    public function __construct(private readonly DocumentsGate $access) {}

    public function resolve(int $fileId, int $userId, FileAction $action): ?bool
    {
        $groupId = DocumentSubmission::query()->where('file_id', $fileId)->value('ta_group_id');
        if ($groupId !== null) {
            return $this->access->canView((int) $groupId, $userId);
        }

        $groupId = SimilarityCheck::query()
            ->where(fn ($q) => $q->where('turnitin_proof_file_id', $fileId)->orWhere('genai_proof_file_id', $fileId))
            ->value('ta_group_id');
        if ($groupId !== null) {
            return $this->access->canFollow((int) $groupId, $userId);
        }

        return null;
    }
}
