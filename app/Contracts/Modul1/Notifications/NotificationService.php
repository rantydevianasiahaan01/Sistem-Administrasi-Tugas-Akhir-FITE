<?php

declare(strict_types=1);

// Disalin apa adanya dari Spesifikasi Kontrak Publik Modul 1 v1.0 (30 Nov 2026) §3.
// Bila berkas ini sudah ada di repo (pekerjaan F3), pakai yang di repo.

namespace App\Contracts\Modul1\Notifications;

use App\Contracts\Modul1\Groups\GroupRole;

interface NotificationService
{
    public function notify(int $userId, NotificationData $data): void;

    /** @param list<int> $userIds */
    public function notifyMany(array $userIds, NotificationData $data): void;

    /**
     * Ke semua pengguna yang berperan tertentu pada kelompok, mis. [Member, PrimarySupervisor].
     *
     * @param  list<GroupRole>  $roles
     */
    public function notifyGroup(int $groupId, array $roles, NotificationData $data): void;
}
