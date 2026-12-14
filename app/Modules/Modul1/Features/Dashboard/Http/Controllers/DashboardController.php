<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Dashboard\Http\Controllers;

use App\Modules\Modul1\Features\Dashboard\Services\DashboardBuilder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Beranda (FR-M00-14; Route API v3 §4.5–4.6). Semua akun yang login. */
final class DashboardController
{
    public function __construct(private readonly DashboardBuilder $dashboard) {}

    /** GET /api/v1/dashboard */
    public function show(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->dashboard->build($request->user())]);
    }

    /** Halaman /dashboard (route m1.dashboard). */
    public function page(Request $request): View
    {
        return view('modul1-dashboard::index', ['data' => $this->dashboard->build($request->user())]);
    }
}
