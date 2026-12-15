<?php

declare(strict_types=1);

namespace App\Shared\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Akun dengan kata sandi sementara (users.must_change_password = true, dibuat atau
 * di-reset BAAF) wajib mengganti kata sandi sebelum memakai fitur lain
 * (FR-M00-01 AC4–AC5). Web dialihkan ke halaman ganti kata sandi; API 403
 * dengan reasons[].code = password_change_required.
 */
final class EnsurePasswordIsChanged
{
    public const MESSAGE = 'Ganti kata sandi sementara Anda terlebih dahulu.';

    /** Route yang tetap boleh dibuka selama kata sandi belum diganti. */
    private const ALLOWED = [
        'm1.profile.password', 'm1.profile.password.update', 'logout',
        'api.v1.m1.me', 'api.v1.m1.me.password', 'api.v1.m1.auth.logout', 'api.v1.m1.auth.tokens.destroy',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || $user->getAttribute('must_change_password') !== true || $request->routeIs(...self::ALLOWED)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => self::MESSAGE,
                'reasons' => [['code' => 'password_change_required', 'message' => self::MESSAGE, 'student_id' => null]],
            ], Response::HTTP_FORBIDDEN);
        }

        return redirect()->route('m1.profile.password')->with('warning', self::MESSAGE);
    }
}
