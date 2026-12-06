<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grouping\Policies;

use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\Grouping\Models\Group;
use App\Modules\Modul1\Features\Grouping\Models\GroupLecturer;

/**
 * Kelompok TA (FR-M03-02, -10; Route API v3 §7.1, R2, R3). Hubungan pengguna-kelompok
 * dibaca lewat GroupAccessGate (R8).
 * - Daftar: Koordinator (prodinya) dan BAAF (semua prodi).
 * - Buat: Koordinator TA aktif yang terikat prodi.
 * - Lihat: siapa pun yang punya peran di kelompok (anggota, pembimbing/penguji yang
 *   dipublikasikan, Koordinator prodinya, BAAF). Lintas kelompok = 403 (NFR-26).
 * - Ubah/hapus, tetapkan dan publikasikan pembimbing: Koordinator prodi kelompok.
 * - Ekspor data SK Pembimbing: Koordinator (periode prodinya) dan BAAF (FR-M03-07).
 */
final class GroupPolicy
{
    public function __construct(private readonly GroupAccessGate $gate) {}

    /**
     * Menu Anak penguji (FR-M03-13; Route API §7.3): hanya Dosen dengan penugasan penguji aktif
     * pada kelompok yang sudah dipublikasikan.
     */
    public function viewExaminedGroups(User $user): bool
    {
        return $user->is_active && $user->account_type === AccountType::Lecturer
            && GroupLecturer::query()->where('lecturer_id', $user->id)->where('is_active', true)
                ->whereIn('role', ['examiner_1', 'examiner_2'])
                ->whereIn('ta_group_id', Group::query()->select('id')->where('is_published', true))
                ->exists();
    }

    public function viewAny(User $user): bool
    {
        return $user->is_active && ($user->isBaaf() || ($user->isCoordinator() && $user->study_program_id !== null));
    }

    /** GET /exports/supervisor-sk (FR-M03-07): Koordinator TA (prodinya) dan BAAF (semua prodi). */
    public function exportSk(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->study_program_id !== null && $user->isCoordinatorOf($user->study_program_id);
    }

    public function view(User $user, Group $group): bool
    {
        return $this->gate->rolesIn($group->id, $user->id) !== [];
    }

    public function update(User $user, Group $group): bool
    {
        return $user->isCoordinatorOf($group->study_program_id);
    }

    public function delete(User $user, Group $group): bool
    {
        return $this->update($user, $group);
    }

    /** PUT /groups/{group}/supervisors (M03-04 AC3). */
    public function assignSupervisors(User $user, Group $group): bool
    {
        return $this->update($user, $group);
    }

    /** POST /groups/{group}/supervisors/publish (M03-04 AC4). */
    public function publish(User $user, Group $group): bool
    {
        return $this->update($user, $group);
    }
}
