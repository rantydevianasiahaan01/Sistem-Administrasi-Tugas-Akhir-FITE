<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Progress\Http\Controllers;

use App\Models\User;
use App\Modules\Modul2\Features\Progress\Services\RecapExportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * F12.4: unduh Excel rekap TA atau jadwal asesmen. Hanya BAAF; jenis selain rekap/jadwal (mis. nilai) ditolak (AC-F12.4-02);
 * data periode kosong mengembalikan pengguna dengan keterangan (AC-F12.4-03).
 */
final class RecapExportController
{
    public function __invoke(Request $request, RecapExportService $exports): BinaryFileResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isBaaf() && $user->is_active, 403, 'Ekspor rekap hanya untuk BAAF.');

        $kind = (string) $request->query('jenis', '');
        abort_unless(in_array($kind, [RecapExportService::REKAP, RecapExportService::JADWAL], true), 403, 'BAAF tidak dapat mengekspor nilai. Ekspor nilai hanya dari akun Koordinator TA.');

        $programs = $exports->programs();
        $programId = $request->filled('prodi') ? (int) $request->query('prodi') : null;
        abort_if($programId !== null && ! isset($programs[$programId]), 404, 'Program studi tidak ditemukan.');
        $period = (string) $request->query('periode', '');
        abort_unless(in_array($period, $exports->periodNames(), true), 404, 'Periode tidak ditemukan.');

        $file = $exports->export($kind, $programId, $period, $user->id);
        if ($file === null) {
            $what = $kind === RecapExportService::REKAP ? 'kelompok TA' : 'jadwal asesmen yang terbit';

            return redirect()->route('m2.exports.index', ['prodi' => $programId, 'periode' => $period])
                ->with('error', "Tidak ada data {$what} pada periode {$period} untuk prodi yang dipilih.");
        }

        return response()->download($file['path'], $file['name'], [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }
}
