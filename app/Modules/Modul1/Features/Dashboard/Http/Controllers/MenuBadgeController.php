<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Dashboard\Http\Controllers;

use App\Shared\Navigation\CurrentRole;
use App\Shared\Navigation\Menu;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Angka lencana sidebar terbaru untuk peran pengguna. Dipanggil resources/js/lencana-menu.js setelah setiap aksi
 * Livewire, supaya lencana (mis. Approval Pengajuan, Penjadwalan) langsung berubah tanpa memuat ulang halaman.
 */
final class MenuBadgeController
{
    public function __invoke(Request $request): JsonResponse
    {
        return response()->json(Menu::lencana(CurrentRole::for($request->user())))
            ->header('Cache-Control', 'no-store');
    }
}
