<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Auth\Http\Controllers;

use App\Modules\Modul1\Features\Auth\Http\Requests\TokenRequest;
use App\Modules\Modul1\Features\Auth\Services\AccountAuthenticator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Personal access token untuk klien non-SPA (FR-M00-15). Ability modul1:* membuka
 * route Modul 1, modul2:* membuka route Modul 2 (Route API §3.3).
 */
final class TokenController
{
    public function __construct(private readonly AccountAuthenticator $authenticator) {}

    /** POST /auth/tokens → 201 { data: { token, token_type, name, abilities } }. Token tampil sekali. */
    public function store(TokenRequest $request): JsonResponse
    {
        $user = $this->authenticator->attempt($request->string('username')->value(), $request->string('password')->value());

        /** @var list<string> $abilities */
        $abilities = array_values(array_unique($request->input('abilities')));
        // K-01: token berumur terbatas (config sanctum.expiration, menit); dibersihkan harian oleh sanctum:prune-expired.
        $minutes = (int) config('sanctum.expiration');
        $expiresAt = $minutes > 0 ? now()->addMinutes($minutes) : null;
        $token = $user->createToken($request->string('device_name')->value(), $abilities, $expiresAt);

        return response()->json(['data' => [
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'name' => $token->accessToken->name,
            'abilities' => $abilities,
            'expires_at' => $expiresAt?->toIso8601String(),
        ]], Response::HTTP_CREATED);
    }

    /** DELETE /auth/tokens/current → 204. Hanya untuk permintaan yang memakai token. */
    public function destroyCurrent(Request $request): Response
    {
        $token = $request->user()?->currentAccessToken();

        if (! $token instanceof PersonalAccessToken) {
            throw ValidationException::withMessages([
                'token' => 'Permintaan ini tidak memakai personal access token. Gunakan POST /auth/logout untuk sesi.',
            ]);
        }

        $token->delete();

        return response()->noContent();
    }
}
