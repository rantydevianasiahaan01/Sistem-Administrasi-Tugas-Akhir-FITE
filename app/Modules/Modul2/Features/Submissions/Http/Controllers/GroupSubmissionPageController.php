<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Submissions\Http\Controllers;

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Models\User;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Halaman /kelompok/{group}/pengajuan-sidang (route m2.submissions.group).
 * Parameter {group} diikat menjadi GroupSummary oleh GroupRouteBinding.
 */
final class GroupSubmissionPageController
{
    public function __invoke(GroupSummary $group, Request $request, SubmissionService $service): View
    {
        /** @var User $user */
        $user = $request->user();

        try {
            $service->authorizeGroupContext($group->id, $user);
        } catch (NotAuthorizedException $e) {
            abort(403, $e->getMessage());
        }

        return view('modul2-submissions::pages.student-submission', [
            'groupId' => $group->id,
        ]);
    }
}
