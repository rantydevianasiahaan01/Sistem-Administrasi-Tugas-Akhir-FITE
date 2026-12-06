<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grouping\Http\Controllers;

use App\Modules\Modul1\Features\Grouping\Models\Group;
use App\Modules\Modul1\Features\Grouping\Services\SupervisorSkExport;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Data SK Pembimbing (FR-M03-07; Route API v3 §7.3). API `GET /exports/supervisor-sk` dan unduhan web
 * `/sk-pembimbing/unduh` memakai logika yang sama; halaman `/sk-pembimbing` menampilkan pratinjau.
 */
final class SupervisorSkController
{
    public function __construct(private readonly SupervisorSkExport $export) {}

    /** GET /exports/supervisor-sk?period_id= — .xlsx; header X-Skipped-Groups (AC1–AC2). */
    public function download(Request $request): BinaryFileResponse
    {
        Gate::authorize('exportSk', Group::class);
        $data = $request->validate(['period_id' => ['nullable', 'integer']]);

        $period = $this->export->period($request->user(), isset($data['period_id']) ? (int) $data['period_id'] : null);
        $preview = $this->export->preview($period);
        $path = $this->export->file($preview);

        return response()->download($path, $this->export->filename($period), [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'X-Skipped-Groups' => SupervisorSkExport::skippedHeader($preview['skipped']),
            'X-Exported-Groups' => (string) $preview['groups'],
        ])->deleteFileAfterSend();
    }

    /** /sk-pembimbing — halaman pratinjau + unduh (Koordinator, BAAF). */
    public function page(): View
    {
        Gate::authorize('exportSk', Group::class);

        return view('modul1-grouping::pages.supervisor-sk');
    }
}
