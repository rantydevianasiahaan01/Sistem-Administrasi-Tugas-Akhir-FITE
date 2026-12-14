<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Auth\Http\Controllers;

use App\Modules\Modul1\Features\Auth\Services\PasswordChanger;
use App\Modules\Modul1\Features\Auth\Services\ProfileBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Halaman web Profil Saya dan ganti kata sandi (Route API §4.6; FR-M00-01 AC4–AC5).
 * Porting dari ProfilController branch feat/profil-modul1 (T4-28).
 */
final class ProfileController
{
    public function __construct(
        private readonly ProfileBuilder $profiles,
        private readonly PasswordChanger $passwords,
    ) {}

    /** GET /profil */
    public function show(Request $request): View
    {
        return view('modul1-auth::profile.show', ['profile' => $this->profiles->build($request->user())]);
    }

    /** GET /profil/kata-sandi — juga halaman wajib bagi akun dengan kata sandi sementara. */
    public function editPassword(Request $request): View
    {
        return view('modul1-auth::profile.password', ['forced' => (bool) $request->user()->must_change_password]);
    }

    /** PUT /profil/kata-sandi */
    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();
        $forced = (bool) $user->must_change_password;

        try {
            $this->passwords->change(
                $user,
                $request->only(['current_password', 'password', 'password_confirmation']),
                $request->session()->getId(),
            );
        } catch (ValidationException $e) {
            throw $e->errorBag('password')->redirectTo(url()->previous());
        }

        $request->session()->regenerate(destroy: true);

        return $forced
            ? redirect()->route('m1.dashboard')->with('status', 'Kata sandi berhasil dibuat. Selamat datang!')
            : redirect()->route('m1.profile.show')->with('status', 'Kata sandi berhasil diubah.');
    }
}
