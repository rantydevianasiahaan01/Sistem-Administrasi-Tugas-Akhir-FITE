<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Announcements\Policies;

use App\Models\User;
use App\Modules\Modul1\Features\Announcements\Data\AnnouncementCategory;
use App\Modules\Modul1\Features\Announcements\Models\Announcement;

/** Koordinator TA dan BAAF membuat pengumuman; hanya pembuat yang mengubah, menyematkan, menghapus. */
final class AnnouncementPolicy
{
    public function create(User $user): bool
    {
        return $user->is_active && AnnouncementCategory::allowedFor($user->account_type) !== [];
    }

    public function update(User $user, Announcement $announcement): bool
    {
        return $user->is_active && $announcement->created_by === $user->id;
    }

    public function delete(User $user, Announcement $announcement): bool
    {
        return $this->update($user, $announcement);
    }
}
