<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Progress\Http\Controllers;

use App\Models\User;
use App\Modules\Modul2\Features\Progress\Services\RecapExportService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Halaman /ekspor (m2.exports.index).
 *
 * - BAAF: Ekspor Rekap & Jadwal asli (Figma B11, F12.4), tanpa nilai.
 * - Koordinator: halaman Ekspor Rekap & Nilai (Figma K17); kartu Nilai akhir memakai ekspor F10.5.
 */
final class ExportPageController
{
    public function __invoke(Request $request, RecapExportService $exports): View
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->isCoordinator()) {
            return view('modul1-prototypes::pages.m2-koor-ekspor');
        }

        $periods = $exports->periodNames();

        return view('modul2-progress::pages.baaf-export', [
            'programs' => $exports->programs(),
            'periods' => $periods,
            'selectedProgram' => (string) $request->query('prodi', ''),
            'selectedPeriod' => (string) $request->query('periode', $periods[0] ?? ''),
        ]);
    }
}
