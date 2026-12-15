<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grouping\Http\Controllers;

use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Modules\Modul1\Contracts\Workspace\RoomActor;
use App\Modules\Modul1\Features\Grouping\Models\Group;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Ruang kelompok · tab Pengajuan Perubahan (HTML v6 TabPengajuan R-09; FR-M03-09).
 * Anggota dan pembimbing mengajukan; Koordinator prodi melihat dan memutuskan di menu Pengajuan Perubahan.
 */
final class GroupChangePageController
{
    public function __construct(private readonly GroupAccessGate $gate) {}

    /** {group} pada route milik Grouping sendiri dibinding ke model Group (GroupRouteBinding); kepala ruang memakai GroupSummary. */
    public function __invoke(Request $request, Group $group): View
    {
        $group = $this->gate->summary($group->id);
        $actor = RoomActor::of($this->gate, $group, $request->user());
        abort_unless($actor->canView(), 403, 'Anda tidak terdaftar di kelompok ini.');

        return view('modul1-grouping::pages.group-changes', ['group' => $group, 'actor' => $actor]);
    }
}
