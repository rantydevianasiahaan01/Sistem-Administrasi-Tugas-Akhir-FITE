<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Auth\Http\Controllers;

use App\Modules\Modul1\Features\Auth\Http\Requests\LoginRequest;
use App\Modules\Modul1\Features\Auth\Services\AccountAuthenticator;
use App\Modules\Modul1\Features\Auth\Services\ProfileBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Login/logout sesi SPA lewat API (FR-M00-01, FR-M00-10).
 * Klien SPA memanggil GET /sanctum/csrf-cookie lebih dulu; domainnya harus ada di
 * SANCTUM_STATEFUL_DOMAINS supaya permintaan /api/v1 punya sesi.
 */
final class SessionController
{
    public function __construct(
        private readonly AccountAuthenticator $authenticator,
        private readonly ProfileBuilder $profiles,
    ) {}

    /** POST /auth/login → 200 { data: profil }. */
    public function login(LoginRequest $request): JsonResponse
    {
        if (! $request->hasSession()) {
            throw ValidationException::withMessages([
                'username' => 'Login sesi hanya untuk SPA dari domain di SANCTUM_STATEFUL_DOMAINS. Klien lain memakai POST /api/v1/auth/tokens.',
            ]);
        }

        $user = $this->authenticator->attempt($request->string('username')->value(), $request->string('password')->value());

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return response()->json(['data' => $this->profiles->build($user)]);
    }

    /** POST /auth/logout → 204. Sesi dihapus, atau token yang sedang dipakai dicabut. */
    public function logout(Request $request): Response
    {
        $token = $request->user()?->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        } else {
            Auth::guard('web')->logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }
        }

        return response()->noContent();
    }
}
