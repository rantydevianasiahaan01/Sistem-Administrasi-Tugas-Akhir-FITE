<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grouping\Livewire;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Models\User;
use App\Modules\Modul1\Features\Grouping\Models\GroupChangeRequest;
use App\Modules\Modul1\Features\Grouping\Services\GroupChangeService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Koordinator · Pengajuan Perubahan (FR-M03-09 AC1, AC3): memutuskan ganti pembimbing / anggota. Riwayat tetap. */
final class ChangeRequests extends Component
{
    #[Url]
    public string $status = 'pending';

    public ?int $decideId = null;

    public bool $approve = true;

    public string $note = '';

    public string $notice = '';

    public function buka(int $id, bool $approve): void
    {
        [$this->decideId, $this->approve, $this->note] = [$id, $approve, ''];
        $this->resetErrorBag();
        $this->dispatch('buka-modal', 'putuskan-perubahan');
    }

    public function putuskan(GroupChangeService $svc): void
    {
        $r = GroupChangeRequest::query()->findOrFail((int) $this->decideId);
        $this->resetErrorBag();
        try {
            $svc->decide($this->user(), $r, $this->approve, $this->note);
        } catch (ValidationException $e) {
            $this->addError('note', collect($e->errors())->flatten()->first());

            return;
        } catch (RuleViolationException $e) {
            $this->addError('note', $e->reasons[0]->message ?? $e->getMessage());

            return;
        }
        $this->notice = $this->approve ? 'Pengajuan disetujui dan perubahan diterapkan.' : 'Pengajuan ditolak.';
        $this->dispatch('tutup-modal', 'putuskan-perubahan');
    }

    public function render(GroupChangeService $svc): View
    {
        $u = $this->user();
        abort_unless($u->isCoordinator() && $u->study_program_id !== null, 403);

        return view('modul1-grouping::livewire.change-requests', [
            'rows' => $svc->forProgram((int) $u->study_program_id, $this->status), 'svc' => $svc, 'types' => GroupChangeRequest::TYPES,
        ]);
    }

    private function user(): User
    {
        /** @var User $u */
        $u = Auth::user();

        return $u;
    }
}
