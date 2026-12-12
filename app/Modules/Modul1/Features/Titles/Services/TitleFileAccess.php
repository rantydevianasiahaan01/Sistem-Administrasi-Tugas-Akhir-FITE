<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Titles\Services;

use App\Contracts\Modul1\Files\FileAccessResolver;
use App\Contracts\Modul1\Files\FileAction;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\Titles\Models\TitleProposal;

/**
 * Hak akses berkas proposal usulan judul (title_proposals.short_proposal_file_id):
 * anggota kelompok, Koordinator prodi, pembimbing kelompok, dan dosen prodi yang boleh melihat usulan itu
 * (judul sendiri: semua dosen prodi; mengambil topik: hanya dosen pemilik topik / dosen yang mengambilnya).
 */
final class TitleFileAccess implements FileAccessResolver
{
    public function __construct(
        private readonly GroupAccessGate $groups,
        private readonly TitleProposalService $proposals,
    ) {}

    public function resolve(int $fileId, int $userId, FileAction $action): ?bool
    {
        $proposal = TitleProposal::query()->where('short_proposal_file_id', $fileId)->first();
        if ($proposal === null) {
            return null;
        }
        $user = User::query()->find($userId);
        if ($user === null || ! $user->is_active) {
            return false;
        }
        $g = $proposal->ta_group_id;
        if ($this->groups->isMember($g, $userId) || $this->groups->isCoordinatorOf($g, $userId)
            || $this->groups->isPrimarySupervisor($g, $userId) || $this->groups->isSecondarySupervisor($g, $userId)) {
            return true;
        }

        return $user->account_type === AccountType::Lecturer
            && $user->study_program_id === $this->groups->summary($g)->studyProgramId
            && $this->proposals->visibleToLecturer($proposal, $user);
    }
}
