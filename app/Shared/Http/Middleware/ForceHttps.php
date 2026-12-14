<?php

declare(strict_types=1);

namespace App\Shared\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Langkah 1 urutan pemeriksaan (Route API §18.1, FR-M00-11 AC2):
 * alihkan HTTP ke HTTPS dan kirim HSTS.
 *
 * Disiapkan di S4 (FR-M00-12), diaktifkan di S6 lewat MODUL1_FORCE_HTTPS=true.
 * Saat nonaktif, middleware ini tidak mengubah apa pun (dev lokal tetap HTTP).
 */
final class ForceHttps
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('modul1.https.force')) {
            return $next($request);
        }

        if (! $request->secure()) {
            // 308 mempertahankan metode dan body (POST tetap POST)
            return redirect()->secure($request->getRequestUri(), 308);
        }

        $response = $next($request);

        $hsts = 'max-age='.(int) config('modul1.https.hsts_max_age');
        if (config('modul1.https.hsts_include_subdomains')) {
            $hsts .= '; includeSubDomains';
        }
        $response->headers->set('Strict-Transport-Security', $hsts);

        return $response;
    }
}
