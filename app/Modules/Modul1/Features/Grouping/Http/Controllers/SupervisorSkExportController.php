<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grouping\Http\Controllers;

use App\Models\User;
use App\Modules\Modul1\Features\Grouping\Services\SupervisorSkService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** GET /exports/supervisor-sk (Route API §7, FR-M03-07 AC1): .xlsx; header X-Skipped-Groups. KOOR (prodinya), BAAF. */
final class SupervisorSkExportController
{
    public function __invoke(Request $request, SupervisorSkService $sk): BinaryFileResponse
    {
        /** @var User $user */
        $user = $request->user();
        $program = $user->isBaaf() ? (int) $request->integer('study_program_id') : (int) $user->study_program_id;
        abort_unless(($user->isBaaf() || $user->isCoordinator()) && $program > 0, 403);
        $period = $request->integer('period_id') ?: null;
        $out = $sk->export($program, $period);

        return response()->download($out['path'], 'data-sk-pembimbing.xlsx', ['X-Skipped-Groups' => (string) $out['skipped']])->deleteFileAfterSend();
    }
}
