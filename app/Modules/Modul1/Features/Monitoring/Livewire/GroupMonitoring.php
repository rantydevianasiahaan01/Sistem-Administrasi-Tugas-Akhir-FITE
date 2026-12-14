<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Monitoring\Livewire;

use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Models\User;
use App\Modules\Modul1\Contracts\Grouping\GroupReader;
use App\Modules\Modul1\Features\Monitoring\Services\InactivityService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Koordinator · Pemantauan Kelompok (Figma K08, FR-M04-08): aktif / peringatan / tidak aktif, LA belum masuk, pengingat. */
final class GroupMonitoring extends Component
{
    #[Url]
    public string $status = '';

    #[Url]
    public string $pembimbing = '';

    public string $notice = '';

    /** Kartu ringkasan berfungsi sebagai filter; klik kartu yang sama lagi untuk menampilkan semua. */
    public function saring(string $status): void
    {
        $this->status = $this->status === $status ? '' : $status;
    }

    public function resetFilter(): void
    {
        $this->status = '';
        $this->pembimbing = '';
    }

    public function ingatkan(int $groupId, GroupAccessGate $gate, NotificationService $notifications): void
    {
        $user = $this->coordinator();
        abort_unless($gate->isCoordinatorOf($groupId, $user->id), 403);
        $g = $gate->summary($groupId);
        $notifications->notifyGroup($groupId, [GroupRole::Member, GroupRole::PrimarySupervisor], new NotificationData(
            type: 'inactivity_reminder', title: "Pengingat bimbingan · {$g->name}",
            body: 'Koordinator TA mengingatkan: unggah MoM bimbingan dan LA mingguan agar kelompok tidak tercatat tidak aktif.',
            routeName: 'm1.groups.sessions', routeParams: ['group' => $groupId], groupId: $groupId,
            dedupeKey: 'inactivity:'.$groupId.':'.now()->format('Y-m-d'),
        ));
        $this->notice = "Pengingat dikirim ke anggota dan Pembimbing Utama {$g->name}.";
    }

    public function render(GroupReader $groups, GroupAccessGate $gate, InactivityService $inactivity, PeriodReader $periods): View
    {
        $user = $this->coordinator();
        $period = $periods->activePeriod((int) $user->study_program_id);
        $rows = [];
        foreach ($groups->groupIdsInProgram((int) $user->study_program_id, $period?->id) as $id) {
            $g = $gate->summary($id);
            if (! $g->supervisorsPublished) {
                continue;
            }
            $p1 = collect($g->lecturers)->first(fn ($l) => $l->role === GroupRole::PrimarySupervisor);
            $rows[] = ['group' => $g, 'p1' => $p1] + $inactivity->evaluate($g);
        }
        $counts = collect($rows)->countBy('status')->all();
        $supervisors = collect($rows)->pluck('p1')->filter()->unique('lecturerId')->sortBy('name')->values();
        $shown = array_values(array_filter($rows, fn ($r) => ($this->status === '' || $r['status'] === $this->status)
            && ($this->pembimbing === '' || ($r['p1']?->lecturerId ?? 0) === (int) $this->pembimbing)));
        usort($shown, fn ($a, $b) => $b['weeks'] <=> $a['weeks']);

        return view('modul1-monitoring::livewire.group-monitoring', [
            'rows' => $shown, 'counts' => $counts, 'supervisors' => $supervisors, 'total' => count($rows),
            'threshold' => $rows !== [] ? $inactivity->threshold($rows[0]['group']->id) : 2,
            'deadline' => $rows !== [] ? $inactivity->laDeadline($rows[0]['group']->id) : null,
        ]);
    }

    private function coordinator(): User
    {
        /** @var User $u */
        $u = Auth::user();
        abort_unless($u->isCoordinator() && $u->study_program_id !== null, 403);

        return $u;
    }
}
