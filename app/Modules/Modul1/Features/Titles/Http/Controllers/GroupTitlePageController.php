<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Titles\Http\Controllers;

use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Modules\Modul1\Contracts\Workspace\RoomActor;
use App\Modules\Modul1\Features\Titles\Models\TitleProposal;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

/** Halaman /kelompok/{group}/judul (route m1.groups.title). {group} → GroupSummary. */
final class GroupTitlePageController
{
    public function __construct(private readonly GroupAccessGate $gate) {}

    public function __invoke(GroupSummary $group): View
    {
        Gate::authorize('viewForGroup', [TitleProposal::class, $group]);

        return view('modul1-titles::pages.group-title', ['group' => $group, 'actor' => RoomActor::of($this->gate, $group, auth()->user())]);
    }
}
