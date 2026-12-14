<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Submissions\Http\Controllers;

use App\Models\AccountType;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Halaman /pengajuan-sidang (route m2.submissions.queue, Rancangan Route API v3 §10).
 *
 * - Koordinator TA: Approval Pengajuan (F06.4).
 * - Dosen: dialihkan ke halaman Persetujuan Pembimbing miliknya (m2.submissions.approvals).
 * - Peran lain: 403.
 */
final class CoordinatorApprovalPageController
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $type = $user->account_type;
        if (is_string($type)) {
            $type = AccountType::tryFrom($type);
        }

        if ($type === AccountType::Lecturer) {
            return redirect()->route('m2.submissions.approvals');
        }

        abort_unless($type === AccountType::Coordinator, 403, 'Halaman ini khusus Koordinator TA.');

        return view('modul2-submissions::pages.coordinator-approval');
    }
}
