<?php

namespace App\Modul1\Http\Middleware;

use App\Modul1\Http\Controllers\ProfilController;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * T4-28: pengguna yang masih memakai kata sandi sementara (must_change_password = true)
 * diarahkan ke halaman "Ganti kata sandi sementara" sebelum bisa membuka halaman lain.
 *
 * Kolom must_change_password berasal dari ERD v1.6 (dibuat lewat skema tim).
 * Selama kolom itu belum ada, middleware ini tidak melakukan apa-apa.
 */
class WajibGantiKataSandi
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user
            && ProfilController::wajibGanti($user)
            && ! $request->routeIs('modul1.kata-sandi-awal*', 'logout')) {
            return redirect()->route('modul1.kata-sandi-awal');
        }

        return $next($request);
    }
}
