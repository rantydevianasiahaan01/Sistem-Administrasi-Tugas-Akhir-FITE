<?php

declare(strict_types=1);

namespace App\Shared\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route API §18.1 langkah 2: pengguna yang sudah login harus berakun aktif.
 * Akun yang dinonaktifkan BAAF saat masih punya sesi/token langsung ditolak:
 * API 401, web dikeluarkan lalu dialihkan ke /login (FR-M00-01, FR-M00-12).
 *
 * Hanya menolak bila is_active bernilai false secara tegas.
 */
final class EnsureAccountIsActive
{
    public const MESSAGE = 'Akun Anda tidak aktif. Hubungi BAAF.';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || $user->getAttribute('is_active') !== false) {
            return $next($request);
        }

        $token = method_exists($user, 'currentAccessToken') ? $user->currentAccessToken() : null;
        if ($token !== null && method_exists($token, 'delete')) {
            $token->delete();
        }

        if ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => self::MESSAGE], Response::HTTP_UNAUTHORIZED);
        }

        return redirect()->route('login')->withErrors(['username' => self::MESSAGE]);
    }
}
