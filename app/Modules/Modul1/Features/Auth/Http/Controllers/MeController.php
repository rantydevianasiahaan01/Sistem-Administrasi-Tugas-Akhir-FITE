<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Auth\Http\Controllers;

use App\Modules\Modul1\Features\Auth\Services\PasswordChanger;
use App\Modules\Modul1\Features\Auth\Services\ProfileBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

/** GET /me dan PUT /me/password (FR-M00-01, FR-M00-10). */
final class MeController
{
    public function __construct(
        private readonly ProfileBuilder $profiles,
        private readonly PasswordChanger $passwords,
    ) {}

    public function show(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->profiles->build($request->user())]);
    }

    /** Sesi dan token lain diakhiri; yang sedang dipakai tetap berlaku. */
    public function updatePassword(Request $request): JsonResponse
    {
        $user = $request->user();
        $token = $user->currentAccessToken();

        $this->passwords->change(
            $user,
            $request->only(['current_password', 'password', 'password_confirmation']),
            $request->hasSession() ? $request->session()->getId() : null,
            $token instanceof PersonalAccessToken ? $token->id : null,
        );

        if ($request->hasSession()) {
            $request->session()->regenerate(destroy: true);
        }

        return response()->json([
            'message' => 'Kata sandi berhasil diubah.',
            'data' => $this->profiles->build($user->refresh()),
        ]);
    }
}
