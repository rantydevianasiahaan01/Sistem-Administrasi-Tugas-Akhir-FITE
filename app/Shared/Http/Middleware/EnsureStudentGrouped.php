<?php

declare(strict_types=1);

namespace App\Shared\Http\Middleware;

use App\Shared\Navigation\CurrentRole;
use App\Shared\Navigation\Menu;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Halaman fitur kelompok untuk mahasiswa (Seminar & Sidang, Nilai & Kelulusan) baru terbuka setelah
 * pendaftaran Layak DAN dipetakan Koordinator ke kelompok (Figma GABUNGAN M-01, HTML v6 "Menu terkunci").
 * Peran lain tidak terpengaruh. Sebelum itu ditampilkan halaman "Menu terkunci" (HTTP 403), bukan isinya.
 */
final class EnsureStudentGrouped
{
    public function handle(Request $request, Closure $next): Response
    {
        if (CurrentRole::for($request->user()) === 'mahasiswa' && ! Menu::sudahBerkelompok()) {
            return response()->view('modul1-prototypes::pages.terkunci', [], 403);
        }

        return $next($request);
    }
}
