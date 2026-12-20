<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Guidance\Http\Controllers;

use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Contracts\Workspace\RoomActor;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Halaman web M04 Route API §8 (Bimbingan): /kelompok/{group}/jadwal, /mom. */
final class GuidancePageController
{
    public function __construct(private readonly GroupAccessGate $groups) {}

    public function sessions(Request $request, GroupSummary $group): View
    {
        $this->authorize($request, $group);

        return view('modul1-guidance::pages.room', ['group' => $group]);
    }

    private function authorize(Request $request, GroupSummary $group): void
    {
        /** @var User $user */
        $user = $request->user();
        $msg = $request->routeIs('m1.groups.moms')
            ? ($user->isCoordinator() ? 'Hanya Koordinator TA prodi yang memvalidasi MoM/LA.' : 'Anda tidak terdaftar di kelompok ini.') // DEF-M03-001
            : ($user->account_type === AccountType::Student
                ? 'Hanya anggota kelompok yang dapat mengajukan jadwal.'
                : 'Hanya pembimbing tujuan yang dapat menanggapi jadwal ini.');
        abort_unless(RoomActor::of($this->groups, $group, $user)->canView(), 403, $msg);
    }
}
