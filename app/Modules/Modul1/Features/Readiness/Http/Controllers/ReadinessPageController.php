<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Readiness\Http\Controllers;

use App\Contracts\Modul1\Configuration\ConfigurationReader;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Contracts\Modul1\Readiness\ReadinessService;
use App\Models\User;
use App\Modules\Modul1\Contracts\Workspace\RoomActor;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Throwable;

/** /kelompok/{group}/kesiapan (Route API §9, FR-M05-08): siap_maju + alasan per syarat dan per anggota, per tahap. */
final class ReadinessPageController
{
    public function __construct(
        private readonly GroupAccessGate $groups,
        private readonly ConfigurationReader $config,
        private readonly ReadinessService $readiness,
    ) {}

    public function __invoke(Request $request, GroupSummary $group): View
    {
        /** @var User $user */
        $user = $request->user();
        $actor = RoomActor::of($this->groups, $group, $user);
        abort_unless($actor->canView(), 403);

        try {
            $stages = $this->config->snapshotForGroup($group->id)->stages;
        } catch (Throwable) {
            $stages = [];
        }
        usort($stages, fn ($a, $b) => $a->order <=> $b->order);
        $results = [];
        foreach ($stages as $s) {
            try {
                $results[] = ['stage' => $s, 'r' => $this->readiness->evaluate($group->id, $s->id)];
            } catch (Throwable) {
                // tahap tanpa data: lewati
            }
        }

        return view('modul1-readiness::pages.readiness', ['group' => $group, 'actor' => $actor, 'results' => $results]);
    }
}
