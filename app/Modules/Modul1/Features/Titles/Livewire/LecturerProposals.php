<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Titles\Livewire;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Modules\Modul1\Features\Titles\Data\ProposalStatus;
use App\Modules\Modul1\Features\Titles\Models\TitleProposal;
use App\Modules\Modul1\Features\Titles\Services\TitleProposalService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

/**
 * Halaman /usulan-judul (FR-M03-03 AC3–AC5). Dosen melihat usulan yang menunggu di prodinya
 * (hanya judul, deskripsi, bidang), mengambil, atau menolak dengan alasan.
 */
final class LecturerProposals extends Component
{
    public ?int $decliningId = null;

    public string $reason = '';

    public ?string $notice = null;

    /** @var list<string> */
    public array $problems = [];

    public function mount(): void
    {
        Gate::authorize('viewAny', TitleProposal::class);
    }

    public function claim(int $id, TitleProposalService $proposals): void
    {
        $this->resetFeedback();
        $proposal = $this->authorized($id);
        try {
            $proposals->claim($proposal, auth()->user());
            $this->notice = "Usulan \"{$proposal->title}\" Anda ambil. Menunggu validasi Koordinator.";
        } catch (RuleViolationException $e) {
            $this->problems = [$e->getMessage()];
        }
    }

    public function startDecline(int $id): void
    {
        $this->authorized($id);
        $this->resetFeedback();
        $this->decliningId = $id;
        $this->reason = '';
        $this->resetValidation();
    }

    public function cancelDecline(): void
    {
        $this->reset(['decliningId', 'reason']);
    }

    public function decline(TitleProposalService $proposals): void
    {
        $this->resetFeedback();
        $proposal = $this->authorized((int) $this->decliningId);
        $data = $this->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']], [], ['reason' => 'alasan']);
        try {
            $proposals->decline($proposal, auth()->user(), $data['reason']);
            $this->notice = "Usulan \"{$proposal->title}\" ditolak.";
        } catch (RuleViolationException $e) {
            $this->problems = [$e->getMessage()];
        }
        $this->reset(['decliningId', 'reason']);
    }

    public function render(TitleProposalService $proposals): View
    {
        $user = auth()->user();

        return view('modul1-titles::livewire.lecturer-proposals', [
            'pending' => $proposals->inProgram((int) $user->study_program_id, ProposalStatus::PendingLecturer),
            'claimed' => $proposals->claimedBy($user->id),
        ]);
    }

    private function authorized(int $id): TitleProposal
    {
        $proposal = TitleProposal::query()->findOrFail($id);
        Gate::authorize('claim', $proposal);

        return $proposal;
    }

    private function resetFeedback(): void
    {
        $this->notice = null;
        $this->problems = [];
    }
}
