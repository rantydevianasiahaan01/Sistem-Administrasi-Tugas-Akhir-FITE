<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Readiness\Http\Controllers;

use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Models\User;
use App\Modules\Modul1\Contracts\Workspace\RoomActor;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** /kelompok/{group}/kesiapan (Route API §9, FR-M05-08): siap_maju + alasan per syarat dan per anggota, per tahap. */
final class ReadinessPageController
{
    public function __construct(
        private readonly GroupAccessGate $groups,
    ) {}

    public function __invoke(Request $request, GroupSummary $group): View
    {
        /** @var User $user */
        $user = $request->user();
        $actor = RoomActor::of($this->groups, $group, $user);
        abort_unless($actor->canView(), 403);

        // Tabel kesiapan dihitung komponen x-modul1.kesiapan-maju (dipakai juga tab Ringkasan dan Dokumen).
        return view('modul1-readiness::pages.readiness', ['group' => $group, 'actor' => $actor]);
    }
}
