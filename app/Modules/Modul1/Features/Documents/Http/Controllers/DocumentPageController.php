<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Documents\Http\Controllers;

use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Models\User;
use App\Modules\Modul1\Contracts\Workspace\RoomActor;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Halaman web M05 (Route API §9): /kelompok/{group}/dokumen dan /similarity (tab Dokumen ruang kelompok). */
final class DocumentPageController
{
    public function __construct(private readonly GroupAccessGate $groups) {}

    public function __invoke(Request $request, GroupSummary $group): View
    {
        /** @var User $user */
        $user = $request->user();
        $actor = RoomActor::of($this->groups, $group, $user);
        abort_unless($actor->canView() || $actor->ctx === 'examiner', 403);

        return view('modul1-documents::pages.documents', ['group' => $group]);
    }
}
