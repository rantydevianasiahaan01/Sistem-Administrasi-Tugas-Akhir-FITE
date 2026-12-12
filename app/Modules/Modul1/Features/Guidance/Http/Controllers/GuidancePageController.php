<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Guidance\Http\Controllers;

use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Models\User;
use App\Modules\Modul1\Contracts\Workspace\RoomActor;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Halaman web M04 Route API §8 (Bimbingan): /kelompok/{group}/jadwal, /mom, /formulir-bimbingan. */
final class GuidancePageController
{
    public function __construct(private readonly GroupAccessGate $groups) {}

    public function sessions(Request $request, GroupSummary $group): View
    {
        $this->authorize($request, $group);

        return view('modul1-guidance::pages.room', ['group' => $group]);
    }

    public function forms(Request $request, GroupSummary $group): View
    {
        $this->authorize($request, $group);

        return view('modul1-guidance::pages.forms', ['group' => $group]);
    }

    private function authorize(Request $request, GroupSummary $group): void
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless(RoomActor::of($this->groups, $group, $user)->canView(), 403);
    }
}
