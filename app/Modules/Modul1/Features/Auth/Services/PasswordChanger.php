<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Auth\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * Ganti kata sandi oleh pemilik akun (FR-M00-01 AC4–AC5, FR-M00-10), dipakai
 * PUT /me/password dan halaman /profil/kata-sandi.
 *
 * Aturan: kata sandi saat ini benar; baru memenuhi Password::defaults() (min. 8,
 * huruf dan angka; AppServiceProvider), dikonfirmasi, dan berbeda dari yang lama.
 * Setelah berhasil: must_change_password = false, lalu sesi web dan token API
 * LAIN milik pengguna diakhiri (sesi/token yang sedang dipakai tetap hidup).
 */
final class PasswordChanger
{
    public function __construct(private readonly DatabaseSessionTerminator $sessions) {}

    /**
     * @param  array<string, mixed>  $input  current_password, password, password_confirmation
     *
     * @throws ValidationException
     */
    public function change(User $user, array $input, ?string $keepSessionId = null, ?int $keepTokenId = null): void
    {
        $data = Validator::make($input, [
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ], [], [
            'current_password' => 'kata sandi saat ini',
            'password' => 'kata sandi baru',
        ])->validate();

        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages(['current_password' => 'Kata sandi saat ini salah.']);
        }

        if (Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['password' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.']);
        }

        DB::transaction(function () use ($user, $data, $keepSessionId, $keepTokenId) {
            $user->forceFill([
                'password' => Hash::make($data['password']),
                'must_change_password' => false,
            ])->save();

            $this->sessions->terminateOthers($user->id, $keepSessionId, $keepTokenId);
        });
    }
}
