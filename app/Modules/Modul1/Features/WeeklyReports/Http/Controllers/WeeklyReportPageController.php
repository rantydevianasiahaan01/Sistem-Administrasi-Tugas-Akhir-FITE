<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\WeeklyReports\Http\Controllers;

use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Models\User;
use App\Modules\Modul1\Contracts\Workspace\RoomActor;
use App\Modules\Modul1\Features\WeeklyReports\Models\WeeklyReport;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** /kelompok/{group}/la dan /kelompok/{group}/la/{weeklyReport} (Route API §8 halaman web M04). Penguji 403. */
final class WeeklyReportPageController
{
    public function __construct(private readonly GroupAccessGate $groups) {}

    public function index(Request $request, GroupSummary $group): View
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless(RoomActor::of($this->groups, $group, $user)->canView(), 403, $user->isCoordinator() ? 'Hanya Koordinator TA prodi yang memvalidasi MoM/LA.' : 'Anda tidak terdaftar di kelompok ini.'); // DEF-M03-001

        return view('modul1-weekly-reports::pages.room', ['group' => $group]);
    }

    public function show(Request $request, GroupSummary $group, int $weeklyReport): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless(RoomActor::of($this->groups, $group, $user)->canView(), 403, $user->isCoordinator() ? 'Hanya Koordinator TA prodi yang memvalidasi MoM/LA.' : 'Anda tidak terdaftar di kelompok ini.'); // DEF-M03-001

        $la = WeeklyReport::query()->where('ta_group_id', $group->id)->findOrFail($weeklyReport);

        return redirect()->route('m1.groups.weekly-reports', ['group' => $group->id, 'w' => $la->week_number]);
    }
}
