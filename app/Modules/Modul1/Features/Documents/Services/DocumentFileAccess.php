<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Documents\Services;

use App\Contracts\Modul1\Files\FileAccessResolver;
use App\Contracts\Modul1\Files\FileAction;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Hak akses file dokumen kerja (document_submissions.file_id) dan bukti Turnitin/GenAI (similarity_checks):
 * anggota, pembimbing, Koordinator prodi, BAAF; penguji hanya dokumen kerja (Route API §9, Tabel 3.1 SRS).
 */
final class DocumentFileAccess implements FileAccessResolver
{
    public function __construct(private readonly GroupAccessGate $groups) {}

    public function resolve(int $fileId, int $userId, FileAction $action): ?bool
    {
        $groupId = DB::table('document_submissions')->where('file_id', $fileId)->value('ta_group_id');
        $isDocument = $groupId !== null;
        $groupId ??= DB::table('similarity_checks')->where('turnitin_proof_file_id', $fileId)->orWhere('genai_proof_file_id', $fileId)->value('ta_group_id');
        if ($groupId === null) {
            return null;
        }
        $user = User::query()->find($userId);
        if ($user === null || ! $user->is_active) {
            return false;
        }
        $g = (int) $groupId;
        if ($user->isBaaf()) {
            return true;
        }

        return $this->groups->isMember($g, $userId) || $this->groups->isPrimarySupervisor($g, $userId)
            || $this->groups->isSecondarySupervisor($g, $userId) || $this->groups->isCoordinatorOf($g, $userId)
            || ($isDocument && $this->groups->isExaminer($g, $userId));
    }
}
