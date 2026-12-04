<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Announcements\Policies;

use App\Models\User;
use App\Modules\Modul1\Features\Announcements\Models\Announcement;
use App\Modules\Modul1\Features\Announcements\Services\AnnouncementAudience;
use App\Modules\Modul1\Features\Announcements\Services\AnnouncementManager;

/**
 * FR-M00-13 / AS-06: Koordinator TA dan BAAF membuat; hanya pembuat yang mengubah, menghapus,
 * menerbitkan, menyematkan, dan mengelola lampiran. Hak lihat dari AnnouncementAudience.
 */
final class AnnouncementPolicy
{
    public function __construct(private readonly AnnouncementAudience $audience) {}

    public function view(User $user, Announcement $announcement): bool
    {
        return $this->audience->canView($user, $announcement);
    }

    /** Halaman /kelola/pengumuman. */
    public function manage(User $user): bool
    {
        return AnnouncementManager::canAuthor($user);
    }

    public function create(User $user): bool
    {
        return AnnouncementManager::canAuthor($user);
    }

    public function update(User $user, Announcement $announcement): bool
    {
        return AnnouncementManager::canAuthor($user) && $announcement->created_by === $user->id;
    }

    public function delete(User $user, Announcement $announcement): bool
    {
        return $this->update($user, $announcement);
    }
}
