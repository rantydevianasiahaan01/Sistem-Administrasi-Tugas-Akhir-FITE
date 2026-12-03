<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Auth\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Memeriksa username + kata sandi untuk semua jalur login: form web (Fortify),
 * POST /auth/login (sesi SPA), dan POST /auth/tokens (FR-M00-01, -10, -15).
 *
 * Username tidak peka huruf besar/kecil (disimpan huruf kecil, Route API §3.4).
 * Gagal = ValidationException pada kolom `username` (HTTP 422). Akun nonaktif
 * ditolak dengan pesan sendiri, tetapi hanya setelah kata sandinya benar, supaya
 * status akun tidak bocor ke orang yang tidak tahu kata sandinya.
 */
final class AccountAuthenticator
{
    public const FAILED = 'Username atau kata sandi salah.';

    public const INACTIVE = 'Akun Anda tidak aktif. Hubungi BAAF.';

    public function attempt(string $username, string $password): User
    {
        $user = User::query()->where('username', mb_strtolower(trim($username)))->first();

        // Hash tetap dihitung walau pengguna tidak ada, agar waktu respons tidak membocorkan username.
        $valid = Hash::check($password, $user?->password ?? '$2y$12$'.str_repeat('a', 53));

        if ($user === null || ! $valid) {
            throw ValidationException::withMessages(['username' => self::FAILED]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages(['username' => self::INACTIVE]);
        }

        if (Hash::needsRehash($user->password)) {
            $user->forceFill(['password' => Hash::make($password)])->save();
        }

        return $user;
    }
}
