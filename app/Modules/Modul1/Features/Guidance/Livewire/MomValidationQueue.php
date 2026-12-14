<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Guidance\Livewire;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Models\User;
use App\Modules\Modul1\Contracts\Grouping\GroupReader;
use App\Modules\Modul1\Contracts\Workspace\RoomActor;
use App\Modules\Modul1\Features\Guidance\Models\MeetingMinute;
use App\Modules\Modul1\Features\Guidance\Services\MeetingMinuteService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Koordinator TA · Validasi MoM & LA › MoM mingguan (prototipe v6 K-20, langkah 9): antrean MoM yang sudah disetujui
 * Pembimbing 1 dari semua kelompok prodi, dengan Validasi (+ feedback opsional), Kembalikan, dan Feedback; lalu riwayat.
 */
final class MomValidationQueue extends Component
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

    public function validasi(MeetingMinuteService $svc): void
    {
        $this->run(function () use ($svc) {
            [$mom, $actor] = $this->target();
            $svc->validate($actor, $mom, $this->fbTipe, $this->fbIsi);
            $this->tutup('q-validasi-mom', "MoM {$mom->code()} {$actor->group->name} divalidasi".($this->fbTipe !== '' ? ' dan feedback dikirim.' : '.'));
        }, ['fbType' => 'fbTipe', 'fbContent' => 'fbIsi']);
    }

    public function kembalikan(MeetingMinuteService $svc): void
    {
        $this->run(function () use ($svc) {
            [$mom, $actor] = $this->target();
            $svc->returnByCoordinator($actor, $mom, $this->alasan);
            $this->tutup('q-kembalikan-mom', "MoM {$mom->code()} {$actor->group->name} dikembalikan ke kelompok.");
        }, ['note' => 'alasan']);
    }

    public function feedback(MeetingMinuteService $svc): void
    {
        $this->run(function () use ($svc) {
            [$mom, $actor] = $this->target();
            $svc->feedback($actor, $mom, $this->fbTipe, $this->fbIsi);
            $this->tutup('q-feedback-mom', "Feedback MoM {$mom->code()} {$actor->group->name} dikirim.");
        }, ['fbType' => 'fbTipe', 'fbContent' => 'fbIsi']);
    }

    public function render(GroupAccessGate $gate): View
    {
        $ids = $this->groupIds();
        $rows = MeetingMinute::query()->with('feedbacks')->whereIn('ta_group_id', $ids)
            ->where(fn ($q) => $q->whereIn('status', ['pending_coordinator', 'approved', 'cancelled'])
                ->orWhere(fn ($r) => $r->where('status', 'returned')->where('returned_by_coordinator', true)))
            ->orderByDesc('updated_at')->get();
        $names = User::query()->whereIn('id', $rows->pluck('approved_by')->filter()->unique()->all())->pluck('name', 'id');
        $groups = [];
        foreach ($rows->pluck('ta_group_id')->unique() as $id) {
            $groups[(int) $id] = $gate->summary((int) $id);
        }

        return view('modul1-guidance::livewire.mom-validation-queue', [
            'menunggu' => $rows->where('status', 'pending_coordinator')->sortBy('approved_at')->values(),
            'riwayat' => $rows->where('status', '!=', 'pending_coordinator')
                ->sortByDesc(fn ($r) => ($r->validated_at ?? $r->updated_at)?->getTimestamp())->take(30)->values(),
            'groups' => $groups,
            'nama' => $names,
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

    /** @return array{0: MeetingMinute, 1: RoomActor} */
    private function target(): array
    {
        $mom = MeetingMinute::query()->whereIn('ta_group_id', $this->groupIds())->findOrFail((int) $this->targetId);
        $gate = app(GroupAccessGate::class);

        return [$mom, RoomActor::of($gate, $gate->summary($mom->ta_group_id), $this->user())];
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
