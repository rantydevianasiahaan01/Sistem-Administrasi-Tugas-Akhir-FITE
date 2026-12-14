<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\UserManagement\Data;

use App\Models\User;

/** Hasil pembuatan akun: kata sandi awal hanya ada di objek ini dan tampil sekali (BR-15, R9). */
final readonly class CreatedAccount
{
    public function __construct(
        public User $user,
        public string $plainPassword,
    ) {}
}
