<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Documents\Services;

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupRole;

/**
 * Hak akses fitur Documents lewat GroupAccessGate (DoD 2; Route API §9, Tabel 3.1 SRS):
 * - lihat checklist/pengumpulan: siapa pun yang berperan di kelompok (anggota, pembimbing, penguji,
 *   Koordinator prodi, BAAF);
 * - unggah dokumen dan hasil similarity: anggota aktif;
 * - review: Pembimbing 1/2 (yang sudah dipublikasikan);
 * - riwayat review dan similarity: anggota, pembimbing, Koordinator;
 * - validasi similarity: Koordinator TA prodi kelompok (PBB = 403).
 */
final class DocumentsGate
{
    public function __construct(private readonly GroupAccessGate $gate) {}

    /** @return list<string> nilai GroupRole */
    public function roles(int $groupId, int $userId): array
    {
        return array_map(fn (GroupRole $r) => $r->value, $this->gate->rolesIn($groupId, $userId));
    }

    public function canView(int $groupId, int $userId): bool
    {
        return $this->roles($groupId, $userId) !== [];
    }

    public function isMember(int $groupId, int $userId): bool
    {
        return $this->gate->isMember($groupId, $userId);
    }

    public function isSupervisor(int $groupId, int $userId): bool
    {
        return $this->gate->isPrimarySupervisor($groupId, $userId) || $this->gate->isSecondarySupervisor($groupId, $userId);
    }

    public function isCoordinator(int $groupId, int $userId): bool
    {
        return $this->gate->isCoordinatorOf($groupId, $userId);
    }

    /** Anggota, pembimbing, Koordinator (riwayat review, similarity). */
    public function canFollow(int $groupId, int $userId): bool
    {
        return array_intersect($this->roles($groupId, $userId), [
            GroupRole::Member->value, GroupRole::PrimarySupervisor->value, GroupRole::SecondarySupervisor->value, GroupRole::Coordinator->value,
        ]) !== [];
    }

    public function authorize(bool $allowed, string $action): void
    {
        if (! $allowed) {
            throw NotAuthorizedException::for($action);
        }
    }
}
