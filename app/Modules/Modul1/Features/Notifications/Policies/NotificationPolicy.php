<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Notifications\Policies;

use App\Models\User;
use App\Modules\Modul1\Features\Notifications\Models\Notification;

/** Notifikasi hanya boleh dibaca/ditandai pemiliknya (FR-M00-07 AC3: milik orang lain = 403). */
final class NotificationPolicy
{
    public function view(User $user, Notification $notification): bool
    {
        return $notification->isOwnedBy($user->id);
    }

    public function update(User $user, Notification $notification): bool
    {
        return $notification->isOwnedBy($user->id);
    }
}
