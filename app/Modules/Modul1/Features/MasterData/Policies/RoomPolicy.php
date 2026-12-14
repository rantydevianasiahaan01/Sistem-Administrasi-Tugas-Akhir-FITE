<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\MasterData\Policies;

use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\MasterData\Models\Room;

/** Ruangan (FR-M00-04; Route API §4.3): BAAF mengelola, Koordinator melihat. */
final class RoomPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && in_array($user->account_type, [AccountType::Baaf, AccountType::Coordinator], true);
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->isBaaf();
    }

    public function update(User $user, Room $room): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, Room $room): bool
    {
        return $this->create($user);
    }
}
