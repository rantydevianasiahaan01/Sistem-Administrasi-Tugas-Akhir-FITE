<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Groups;

use App\Contracts\Modul1\Common\ResourceNotFoundException;

interface GroupAccessGate
{
    /** @return list<GroupRole> kosong = tidak punya hubungan dengan kelompok */
    public function rolesIn(int $groupId, int $userId): array;

    public function isMember(int $groupId, int $userId): bool;

    public function isPrimarySupervisor(int $groupId, int $userId): bool;

    public function isSecondarySupervisor(int $groupId, int $userId): bool;

    public function isExaminer(int $groupId, int $userId): bool;

    public function isCoordinatorOf(int $groupId, int $userId): bool;

    /** @throws ResourceNotFoundException */
    public function summary(int $groupId): GroupSummary;

    /** @return list<GroupSummary> kelompok tempat pengguna berperan (anggota/pembimbing/penguji) */
    public function summariesFor(int $userId, ?int $periodId = null): array;
}
