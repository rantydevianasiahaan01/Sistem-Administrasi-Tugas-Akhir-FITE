<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Guidance\Livewire;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Models\User;
use App\Modules\Modul1\Contracts\Workspace\RoomActor;
use App\Modules\Modul1\Features\Guidance\Models\GuidanceForm;
use App\Modules\Modul1\Features\Guidance\Models\MeetingMinute;
use App\Modules\Modul1\Features\Guidance\Services\GuidanceFormService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Formulir bimbingan per fase (HTML v6 TabFormulir, FR-M04-07). Dipakai halaman /kelompok/{group}/formulir-bimbingan dan tab Dokumen. */
final class GuidanceForms extends Component
{
    use WithFileUploads;

    public int $groupId;

    public bool $standalone = false;

    public string $notice = '';

    public string $fase = 'ta_1';

    public $berkas = null;

    public ?int $targetId = null;

    public string $catatan = '';

    public function mount(int $groupId, bool $standalone = false): void
    {
        $this->groupId = $groupId;
        $this->standalone = $standalone;
        abort_unless($this->actor()->canView(), 403);
    }

    public function bukaUnggah(string $fase): void
    {
        $this->fase = $fase;
        $this->reset('berkas');
        $this->resetValidation();
        $this->dispatch('buka-modal', 'unggah-formulir');
    }

    public function unggah(GuidanceFormService $svc): void
    {
        $this->resetValidation();
        try {
            $svc->submit($this->actor(), $this->fase, $this->berkas);
            $this->reset('berkas');
            $this->notice = 'Formulir terkirim ke Koordinator TA.';
            $this->dispatch('tutup-modal', 'unggah-formulir');
        } catch (ValidationException $e) {
            $this->addError('berkas', collect($e->errors())->flatten()->first());
        } catch (RuleViolationException $e) {
            $this->addError('aksi', $e->reasons[0]->message ?? $e->getMessage());
            $this->dispatch('tutup-modal');
        }
    }

    public function setujui(int $id, GuidanceFormService $svc): void
    {
        $this->decide(fn () => $svc->approve($this->actor(), $this->form($id)), 'Formulir disetujui.');
    }

    public function bukaRevisi(int $id): void
    {
        $this->targetId = $id;
        $this->reset('catatan');
        $this->resetValidation();
        $this->dispatch('buka-modal', 'revisi-formulir');
    }

    public function mintaRevisi(GuidanceFormService $svc): void
    {
        $this->decide(function () use ($svc) {
            $svc->requestRevision($this->actor(), $this->form((int) $this->targetId), $this->catatan);
            $this->dispatch('tutup-modal', 'revisi-formulir');
        }, 'Revisi diminta.');
    }

    public function render(GuidanceFormService $svc): View
    {
        $actor = $this->actor();
        $forms = collect($svc->forGroup($this->groupId));
        $approvedMom = MeetingMinute::query()->where('ta_group_id', $this->groupId)->where('status', 'approved')->orderBy('sequence_number')->get();
        $students = $actor->isStudent()
            ? collect($actor->group->members)->where('studentId', $actor->userId)->values()
            : collect($actor->group->members);

        return view('modul1-guidance::livewire.guidance-forms', [
            'actor' => $actor, 'group' => $actor->group, 'forms' => $forms, 'students' => $students, 'approvedMom' => $approvedMom,
            'phases' => GuidanceFormService::PHASES,
        ]);
    }

    private function decide(callable $fn, string $notice): void
    {
        $this->resetValidation();
        try {
            $fn();
            $this->notice = $notice;
        } catch (ValidationException $e) {
            $this->addError('catatan', collect($e->errors())->flatten()->first());
        } catch (RuleViolationException $e) {
            $this->addError('aksi', $e->reasons[0]->message ?? $e->getMessage());
        }
    }

    private function form(int $id): GuidanceForm
    {
        return GuidanceForm::query()->where('ta_group_id', $this->groupId)->findOrFail($id);
    }

    private function actor(): RoomActor
    {
        $gate = app(GroupAccessGate::class);
        /** @var User $user */
        $user = Auth::user();

        return RoomActor::of($gate, $gate->summary($this->groupId), $user);
    }
}
