<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Titles\Policies;

use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\Titles\Models\TitleProposal;
use App\Modules\Modul1\Features\Titles\Models\Topic;
use Illuminate\Auth\Access\Response;

/**
 * Usulan judul (FR-M03-03, -04; Route API §7.2–7.3). Hubungan pengguna-kelompok lewat
 * GroupAccessGate (R8). Ability yang menerima kelompok dipanggil dengan kelas model,
 * mis. Gate::authorize('create', [TitleProposal::class, $group]).
 */
final class TitleProposalPolicy
{
    public function __construct(private readonly GroupAccessGate $gate) {}

    /** GET /title-proposals — dosen aktif yang terikat prodi. */
    public function viewAny(User $user): bool
    {
        return $this->isLecturer($user);
    }

    /** GET /groups/{group}/title-proposals — anggota dan Koordinator prodi. */
    public function viewForGroup(User $user, GroupSummary $group): Response
    {
        $allowed = $this->gate->isMember($group->id, $user->id) || $user->isCoordinatorOf($group->studyProgramId)
            || $this->gate->isPrimarySupervisor($group->id, $user->id) || $this->gate->isSecondarySupervisor($group->id, $user->id);

        return $allowed
            ? Response::allow()
            : Response::deny('Anda tidak terdaftar di kelompok ini.');
    }

    /** POST /groups/{group}/title-proposals — anggota kelompok. */
    public function create(User $user, GroupSummary $group): Response
    {
        return $this->gate->isMember($group->id, $user->id)
            ? Response::allow()
            : Response::deny('Anda tidak terdaftar di kelompok ini.');
    }

    /** Anggota, Koordinator prodi, dosen prodi (isi dibatasi, AC5). */
    public function view(User $user, TitleProposal $proposal): bool
    {
        $programId = $this->gate->summary($proposal->ta_group_id)->studyProgramId;

        return $this->gate->isMember($proposal->ta_group_id, $user->id)
            || $user->isCoordinatorOf($programId)
            || ($this->isLecturer($user) && $user->study_program_id === $programId && $this->seesTopic($user, $proposal));
    }

    /** claim/decline — dosen aktif prodi kelompok. */
    public function claim(User $user, TitleProposal $proposal): Response|bool
    {
        if (! $this->isLecturer($user) || $user->study_program_id !== $this->gate->summary($proposal->ta_group_id)->studyProgramId) {
            return false;
        }

        // DEF-M03-008: dosen bukan pemilik topik mendapat pesan, bukan 403 kosong.
        return $this->seesTopic($user, $proposal)
            ? true
            : Response::deny('Hanya dosen pemilik topik yang dapat mengambil atau menolak usulan ini.');
    }

    /** Usulan yang mengambil topik dosen hanya untuk dosen pemilik topik (masukan 7 Des 2026). */
    private function seesTopic(User $user, TitleProposal $proposal): bool
    {
        return $proposal->topic_id === null || $proposal->selected_by === $user->id
            || Topic::query()->whereKey($proposal->topic_id)->where('lecturer_id', $user->id)->exists();
    }

    /** approve-supervisor / reject-supervisor — Koordinator prodi kelompok. */
    public function validate(User $user, TitleProposal $proposal): bool
    {
        return $user->isCoordinatorOf($this->gate->summary($proposal->ta_group_id)->studyProgramId);
    }

    /** GET /supervisor-validations — Koordinator aktif yang terikat prodi. */
    public function viewValidations(User $user): bool
    {
        return $user->study_program_id !== null && $user->isCoordinatorOf($user->study_program_id);
    }

    private function isLecturer(User $user): bool
    {
        return $user->account_type === AccountType::Lecturer && $user->is_active && $user->study_program_id !== null;
    }
}
