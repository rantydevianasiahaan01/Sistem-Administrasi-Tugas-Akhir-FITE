<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Titles\Livewire;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Groups\GroupAccessGate;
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
            $this->notice = "Usulan \"{$proposal->title}\" Anda setujui. Menunggu validasi Koordinator TA.";
        } catch (RuleViolationException $e) {
            $this->problems = [$e->getMessage(), ...array_map(fn ($r) => $r->message, $e->reasons)];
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
        $data = $this->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']], ['reason.required' => 'Alasan penolakan wajib diisi.'], ['reason' => 'alasan']);
        try {
            $proposals->decline($proposal, auth()->user(), $data['reason']);
            $this->notice = "Usulan \"{$proposal->title}\" ditolak.";
        } catch (RuleViolationException $e) {
            $this->problems = [$e->getMessage(), ...array_map(fn ($r) => $r->message, $e->reasons)];
        }
        $this->reset(['decliningId', 'reason']);
    }

    public function render(TitleProposalService $proposals): View
    {
        $user = auth()->user();

        $pending = $proposals->pendingFor($user);
        $claimed = $proposals->claimedBy($user->id);
        $gate = app(GroupAccessGate::class);
        // Dosen hanya melihat kode kelompok pengusul (masukan 7 Des 2026), bukan nama anggota.
        $codes = $pending->concat($claimed)->pluck('ta_group_id')->unique()
            ->mapWithKeys(fn (int $g) => [$g => $gate->summary($g)->officialCode])->all();

        return view('modul1-titles::livewire.lecturer-proposals', [
            'pending' => $pending,
            'claimed' => $claimed,
            'codes' => $codes,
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
