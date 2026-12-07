<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Titles\Livewire;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\Titles\Data\ProposalStatus;
use App\Modules\Modul1\Features\Titles\Models\TitleProposal;
use App\Modules\Modul1\Features\Titles\Services\TitleProposalService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Halaman /penetapan-pembimbing (FR-M03-04 AC1–AC3). Koordinator memvalidasi dosen pengambil
 * (menjadi Pembimbing 1, opsional memilih Pembimbing 2) atau menolaknya dengan catatan.
 * Publikasi pembimbing dilakukan di halaman /kelompok (fitur Grouping).
 */
final class SupervisorValidations extends Component
{
    /** @var array<int|string, int|string|null> proposalId => id Pembimbing 2 */
    public array $secondary = [];

    /** @var array<int|string, string> proposalId => alasan melebihi kuota (FR-M03-06) */
    public array $quotaReason = [];

    public ?int $rejectingId = null;

    public string $note = '';

    public ?string $notice = null;

    /** @var list<string> */
    public array $problems = [];

    public function mount(): void
    {
        Gate::authorize('viewValidations', TitleProposal::class);
    }

    public function approve(int $id, TitleProposalService $proposals): void
    {
        $this->resetFeedback();
        $proposal = $this->authorized($id);
        $secondaryId = ($this->secondary[$id] ?? null) ? (int) $this->secondary[$id] : null;

        try {
            $proposals->approveSupervisor($proposal, auth()->user(), $secondaryId, trim($this->quotaReason[$id] ?? '') ?: null);
            $this->notice = "Judul \"{$proposal->title}\" disetujui. Publikasikan pembimbing di halaman Kelompok.";
            unset($this->secondary[$id]);
        } catch (RuleViolationException $e) {
            $this->problems = [$e->getMessage(), ...array_map(fn ($r) => $r->message, $e->reasons)];
        } catch (ValidationException $e) {
            $this->problems = array_values($e->validator->errors()->all());
        }
    }

    public function startReject(int $id): void
    {
        $this->authorized($id);
        $this->resetFeedback();
        $this->rejectingId = $id;
        $this->note = '';
        $this->resetValidation();
    }

    public function cancelReject(): void
    {
        $this->reset(['rejectingId', 'note']);
    }

    public function reject(TitleProposalService $proposals): void
    {
        $this->resetFeedback();
        $proposal = $this->authorized((int) $this->rejectingId);
        $data = $this->validate(['note' => ['required', 'string', 'min:5', 'max:1000']], [], ['note' => 'catatan']);
        try {
            $proposals->rejectSupervisor($proposal, auth()->user(), $data['note']);
            $this->notice = "Pilihan dosen untuk \"{$proposal->title}\" ditolak; usulan kembali menunggu dosen.";
        } catch (RuleViolationException $e) {
            $this->problems = [$e->getMessage()];
        }
        $this->reset(['rejectingId', 'note']);
    }

    public function render(TitleProposalService $proposals, GroupAccessGate $gate): View
    {
        $programId = (int) auth()->user()->study_program_id;
        $queue = $proposals->inProgram($programId, ProposalStatus::Selected);

        return view('modul1-titles::livewire.supervisor-validations', [
            'queue' => $queue,
            'groupNames' => $queue->mapWithKeys(fn (TitleProposal $p) => [$p->id => $gate->summary($p->ta_group_id)->name]),
            'lecturers' => User::query()->where('account_type', AccountType::Lecturer->value)->where('can_supervise', true)
                ->where('is_active', true)->where('study_program_id', $programId)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    private function authorized(int $id): TitleProposal
    {
        $proposal = TitleProposal::query()->findOrFail($id);
        Gate::authorize('validate', $proposal);

        return $proposal;
    }

    private function resetFeedback(): void
    {
        $this->notice = null;
        $this->problems = [];
    }
}
