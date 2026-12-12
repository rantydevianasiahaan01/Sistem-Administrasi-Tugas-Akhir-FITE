<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Guidance\Livewire;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Models\User;
use App\Modules\Modul1\Contracts\Grouping\GroupReader;
use App\Modules\Modul1\Contracts\Workspace\RoomActor;
use App\Modules\Modul1\Features\Guidance\Models\GuidanceForm;
use App\Modules\Modul1\Features\Guidance\Services\GuidanceFormService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Koordinator TA · Validasi Turnitin & Formulir › Formulir bimbingan (FR-M04-07, 12 Des 2026): formulir dari Pembimbing
 * Utama semua kelompok prodi diputuskan langsung di sini (Setujui, atau Minta revisi dengan catatan), lalu riwayat.
 */
final class FormValidationQueue extends Component
{
    public string $notice = '';

    public ?int $targetId = null;

    public string $catatan = '';

    public function mount(): void
    {
        abort_unless($this->user()->isCoordinator(), 403);
    }

    public function setujui(int $id, GuidanceFormService $svc): void
    {
        $this->run(function () use ($id, $svc) {
            [$form, $actor] = $this->target($id);
            $svc->approve($actor, $form);
            $this->notice = 'Formulir bimbingan '.GuidanceForm::phaseLabel($form->phase).' '.$actor->group->name.' disetujui.';
        });
    }

    public function bukaRevisi(int $id): void
    {
        $this->targetId = $id;
        $this->reset('catatan');
        $this->resetValidation();
        $this->dispatch('buka-modal', 'q-revisi-formulir');
    }

    public function mintaRevisi(GuidanceFormService $svc): void
    {
        $this->run(function () use ($svc) {
            [$form, $actor] = $this->target((int) $this->targetId);
            $svc->requestRevision($actor, $form, $this->catatan);
            $this->notice = 'Revisi formulir '.$actor->group->name.' diminta.';
            $this->dispatch('tutup-modal', 'q-revisi-formulir');
        });
    }

    public function render(GroupAccessGate $gate): View
    {
        $forms = GuidanceForm::query()->whereIn('ta_group_id', $this->groupIds())->orderByDesc('updated_at')->get();
        $groups = [];
        foreach ($forms->pluck('ta_group_id')->unique() as $id) {
            $groups[(int) $id] = $gate->summary((int) $id);
        }

        return view('modul1-guidance::livewire.form-validation-queue', [
            'menunggu' => $forms->where('status', 'pending')->sortBy('updated_at')->values(),
            'riwayat' => $forms->where('status', '!=', 'pending')->take(30)->values(),
            'groups' => $groups,
            'nama' => User::query()->whereIn('id', $forms->pluck('validated_by')->filter()->unique()->all())->pluck('name', 'id'),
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

    /** @return array{0: GuidanceForm, 1: RoomActor} */
    private function target(int $id): array
    {
        $form = GuidanceForm::query()->whereIn('ta_group_id', $this->groupIds())->findOrFail($id);
        $gate = app(GroupAccessGate::class);

        return [$form, RoomActor::of($gate, $gate->summary($form->ta_group_id), $this->user())];
    }

    private function user(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }

    private function run(callable $fn): void
    {
        $this->resetValidation();
        $this->notice = '';
        try {
            $fn();
        } catch (ValidationException $e) {
            $this->addError('catatan', collect($e->errors())->flatten()->first());
        } catch (RuleViolationException $e) {
            $this->addError('aksi', $e->reasons[0]->message ?? $e->getMessage());
            $this->dispatch('tutup-modal');
        }
    }
}
