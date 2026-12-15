<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\UserManagement\Policies;

use App\Models\AccountType;
use App\Models\User;

/**
 * Kelola Akun hanya untuk BAAF aktif (FR-M00-03 AC6). Route juga memakai middleware role:baaf;
 * Policy ini lapis kedua agar aksi Livewire yang memanggil Service yang sama tetap terlindungi.
 */
final class UserManagementPolicy
{
    public function viewAny(User $actor): bool
    {
        return $this->isBaaf($actor);
    }

    public function view(User $actor, User $target): bool
    {
        return $this->isBaaf($actor);
    }

    public function create(User $actor): bool
    {
        return $this->isBaaf($actor);
    }

    /** Ubah data, peran, dan status akun. BAAF tidak dapat mengubah atau menonaktifkan akunnya sendiri (masukan 11). */
    public function update(User $actor, User $target): bool
    {
        return $this->isBaaf($actor) && ! $this->isServiceAccount($target) && $actor->id !== $target->id;
    }

    /** Hapus permanen: syarat sama dengan ubah (bukan akun sendiri, bukan akun layanan). Riwayat data dicek di layanan. */
    public function delete(User $actor, User $target): bool
    {
        return $this->update($actor, $target);
    }

    public function assignRole(User $actor, User $target): bool
    {
        return $this->update($actor, $target);
    }

    /** Reset kata sandi: satu-satunya tindakan BAAF yang juga boleh untuk akunnya sendiri. */
    public function resetPassword(User $actor, User $target): bool
    {
        return $this->isBaaf($actor) && ! $this->isServiceAccount($target);
    }

    public function import(User $actor): bool
    {
        return $this->isBaaf($actor);
    }

    private function isBaaf(User $actor): bool
    {
        return $actor->isBaaf() && $actor->is_active;
    }

    private function isServiceAccount(User $target): bool
    {
        return $target->account_type === AccountType::Service;
    }
}
