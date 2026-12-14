<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Submissions\Services;

use App\Contracts\Modul1\Examiners\ExaminerAssignmentService;
use App\Contracts\Modul1\Files\FileAccessResolver;
use App\Contracts\Modul1\Files\FileAction;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupRole;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Resolver hak akses berkas pengajuan seminar/sidang (F06.1, F08.1):
 * hanya anggota kelompok, pembimbing (1 & 2), penguji (1 & 2) kelompok terkait,
 * Koordinator TA prodi, atau BAAF yang boleh membuka berkas pengajuan.
 */
final readonly class SubmissionFileAccess implements FileAccessResolver
{
    private const ALLOWED_ROLES = [
        GroupRole::Member,
        GroupRole::PrimarySupervisor,
        GroupRole::SecondarySupervisor,
        GroupRole::Examiner1,
        GroupRole::Examiner2,
        GroupRole::Coordinator,
        GroupRole::Baaf,
    ];

    public function __construct(
        private SubmissionStore $store,
        private GroupAccessGate $groupAccess,
        private ExaminerAssignmentService $examiners,
    ) {}

    public function resolve(int $fileId, int $userId, FileAction $action): ?bool
    {
        $groupId = $this->resolveGroupId($fileId);

        if ($groupId === null) {
            return null;
        }

        try {
            foreach ($this->groupAccess->rolesIn($groupId, $userId) as $role) {
                if (in_array($role, self::ALLOWED_ROLES, true)) {
                    return true;
                }
            }

            $assignment = $this->examiners->current($groupId);
            if ($assignment !== null && ($assignment->examiner1Id === $userId || $assignment->examiner2Id === $userId)) {
                return true;
            }

            return false;
        } catch (Throwable) {
            return false;
        }
    }

    private function resolveGroupId(int $fileId): ?int
    {
        foreach ($this->store->all() as $record) {
            foreach ($record->files as $file) {
                if ($file->fileId === $fileId) {
                    return $record->groupId;
                }
            }
        }

        if (config('modul1.contracts') === 'fake') {
            return null;
        }

        try {
            $dbGroupId = DB::table('submission_files as sf')
                ->join('assessment_submissions as a', 'a.id', '=', 'sf.assessment_submission_id')
                ->where('sf.file_id', $fileId)
                ->value('a.ta_group_id');

            return $dbGroupId !== null ? (int) $dbGroupId : null;
        } catch (Throwable) {
            return null;
        }
    }
}
