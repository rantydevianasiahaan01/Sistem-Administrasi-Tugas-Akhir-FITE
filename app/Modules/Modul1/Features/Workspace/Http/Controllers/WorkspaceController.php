<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Workspace\Http\Controllers;

use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Contracts\Guidance\GuidanceProgressReader;
use App\Modules\Modul1\Contracts\WeeklyReports\WeeklyReportReader;
use App\Modules\Modul1\Contracts\Workspace\RoomActor;
use App\Modules\Modul1\Features\Workspace\Services\WorkspaceBuilder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Ruang kelompok (FR-M03-11; Route API v3 §4.1, §7.1, halaman web M03).
 * {group} dibinding ke GroupSummary (controller di luar fitur Grouping).
 * Akses: anggota, pembimbing/penguji yang dipublikasikan, Koordinator prodi; lainnya 403 (R2, NFR-26).
 */
final class WorkspaceController
{
    public function __construct(
        private readonly WorkspaceBuilder $workspace,
        private readonly GroupAccessGate $gate,
        private readonly GuidanceProgressReader $guidance,
        private readonly WeeklyReportReader $reports,
    ) {}

    /** GET /api/v1/groups/{group}/workspace */
    public function show(Request $request, GroupSummary $group): JsonResponse
    {
        $this->authorizeView($group, $request->user());

        return response()->json(['data' => $this->workspace->build($group, $request->user())]);
    }

    /** GET /api/v1/me/group — kelompok TA milik mahasiswa; data null bila belum dipetakan. */
    public function myGroup(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->account_type === AccountType::Student, 403);
        $group = $this->memberGroup($user);

        return response()->json(['data' => $group === null ? null : $this->workspace->build($group, $user)]);
    }

    /** Halaman /kelompok/{group} (route m1.groups.workspace). */
    public function page(Request $request, GroupSummary $group): View
    {
        $this->authorizeView($group, $request->user());
        $actor = RoomActor::of($this->gate, $group, $request->user());
        $open = $group->supervisorsPublished && $actor->canView();

        // Tab Ringkasan (HTML v6 PageRoom tab "ringkasan"): progres bimbingan valid, sesi berikutnya, hal yang perlu tindakan.
        return view('modul1-workspace::pages.workspace', [
            'ws' => $this->workspace->build($group, $request->user()),
            'group' => $group,
            'actor' => $actor,
            'progres' => $open ? $this->guidance->groupProgress($group) : [],
            'sesiBerikutnya' => $open ? $this->guidance->nextSession($group->id) : null,
            'perluTindakan' => $open ? $this->guidance->pendingFor($actor) + $this->reports->pendingFor($actor) : 0,
        ]);
    }

    /** Halaman /kelompok-saya (menu Mahasiswa "Kelompok Saya"): ke ruang kelompok, atau keadaan kosong. */
    public function mine(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->account_type === AccountType::Student, 403);
        $group = $this->memberGroup($user);

        return $group === null
            ? view('modul1-workspace::pages.no-group')
            : redirect()->route('m1.groups.workspace', ['group' => $group->id]);
    }

    private function authorizeView(GroupSummary $group, User $user): void
    {
        abort_if($this->workspace->rolesOf($group, $user) === [], 403, 'Anda tidak terdaftar di kelompok ini.');
    }

    private function memberGroup(User $user): ?GroupSummary
    {
        foreach ($this->gate->summariesFor($user->id) as $g) {
            if ($this->gate->isMember($g->id, $user->id)) {
                return $g;
            }
        }

        return null;
    }
}
