<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\WeeklyReports\Livewire;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Models\User;
use App\Modules\Modul1\Contracts\Grouping\GroupReader;
use App\Modules\Modul1\Contracts\Workspace\RoomActor;
use App\Modules\Modul1\Features\WeeklyReports\Models\LaFeedback;
use App\Modules\Modul1\Features\WeeklyReports\Models\WeeklyReport;
use App\Modules\Modul1\Features\WeeklyReports\Services\WeeklyReportService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Koordinator TA · Bimbingan › Validasi LA Mingguan: antrean LA bertanda tangan Pembimbing 1 dari semua kelompok prodi,
 * dengan Validasi (feedback wajib) dan Kembalikan; lalu riwayat.
 */
final class LaValidationQueue extends Component
{
    public string $notice = '';

    public ?int $targetId = null;

    public string $alasan = '';

    public string $fbTipe = '';

    public string $fbIsi = '';

    public function mount(): void
    {
        abort_unless($this->user()->isCoordinator(), 403);
    }

    public function buka(int $id, string $modal): void
    {
        $this->targetId = $id;
        $this->reset(['alasan', 'fbTipe', 'fbIsi']);
        $this->resetValidation();
        $this->dispatch('buka-modal', $modal);
    }

    public function validasi(WeeklyReportService $svc): void
    {
        $this->run(function () use ($svc) {
            [$la, $actor] = $this->target();
            $svc->validate($actor, $la, $this->fbTipe, $this->fbIsi);
            $this->tutup('q-validasi-la', $svc->label($actor->group, $la->week_number)." {$actor->group->name} divalidasi dan feedback terkirim.");
        }, ['type' => 'fbTipe', 'content' => 'fbIsi']);
    }

    public function kembalikan(WeeklyReportService $svc): void
    {
        $this->run(function () use ($svc) {
            [$la, $actor] = $this->target();
            $svc->returnByCoordinator($actor, $la, $this->alasan);
            $this->tutup('q-kembalikan-la', $svc->label($actor->group, $la->week_number)." {$actor->group->name} dikembalikan ke kelompok.");
        }, ['note' => 'alasan']);
    }

    public function render(GroupAccessGate $gate, WeeklyReportService $svc): View
    {
        $ids = $this->groupIds();
        $rows = WeeklyReport::query()->withCount('feedbacks')->whereIn('ta_group_id', $ids)
            ->where(fn ($q) => $q->whereIn('status', ['pending_coordinator', 'approved', 'cancelled'])
                ->orWhere(fn ($r) => $r->where('status', 'returned')->where('returned_by_coordinator', true)))
            ->orderByDesc('updated_at')->get();
        $names = User::query()->whereIn('id', $rows->pluck('approved_by')->filter()->unique()->all())->pluck('name', 'id');
        $groups = [];
        foreach ($rows->pluck('ta_group_id')->unique() as $id) {
            $groups[(int) $id] = $gate->summary((int) $id);
        }

        return view('modul1-weekly-reports::livewire.la-validation-queue', [
            'menunggu' => $rows->where('status', 'pending_coordinator')->sortBy('approved_at')->values(),
            'riwayat' => $rows->where('status', '!=', 'pending_coordinator')
                ->sortByDesc(fn ($r) => ($r->validated_at ?? $r->updated_at)?->getTimestamp())->take(30)->values(),
            'groups' => $groups,
            'nama' => $names,
            'types' => LaFeedback::TYPES,
            'laKe' => fn (WeeklyReport $l) => ($n = $svc->laKe($groups[$l->ta_group_id], $l->week_number)) >= 1 ? 'LA ke-'.$n : 'LA',
        ]);
    }

    /** @return list<int> kelompok prodi Koordinator pada periode aktif yang pembimbingnya sudah dipublikasikan */
    private function groupIds(): array
    {
        $user = $this->user();
        if ($user->study_program_id === null) {
            return [];
        }
        $gate = app(GroupAccessGate::class);
        $period = app(PeriodReader::class)->activePeriod((int) $user->study_program_id);

        return array_values(array_filter(app(GroupReader::class)->groupIdsInProgram((int) $user->study_program_id, $period?->id),
            fn ($id) => $gate->summary($id)->supervisorsPublished));
    }

    /** @return array{0: WeeklyReport, 1: RoomActor} */
    private function target(): array
    {
        $la = WeeklyReport::query()->whereIn('ta_group_id', $this->groupIds())->findOrFail((int) $this->targetId);
        $gate = app(GroupAccessGate::class);

        return [$la, RoomActor::of($gate, $gate->summary($la->ta_group_id), $this->user())];
    }

    private function user(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }

    private function tutup(string $modal, string $notice): void
    {
        $this->notice = $notice;
        $this->dispatch('tutup-modal', $modal);
    }

    /** @param array<string,string> $map */
    private function run(callable $fn, array $map = []): void
    {
        $this->resetValidation();
        $this->notice = '';
        try {
            $fn();
        } catch (ValidationException $e) {
            foreach ($e->errors() as $key => $messages) {
                $this->addError($map[$key] ?? $key, $messages[0]);
            }
        } catch (RuleViolationException $e) {
            $this->addError('aksi', $e->reasons[0]->message ?? $e->getMessage());
            $this->dispatch('tutup-modal');
        }
    }
}
