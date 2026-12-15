<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Titles\Livewire;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Contracts\Grouping\GroupReader;
use App\Modules\Modul1\Contracts\Grouping\SupervisorAssignmentService;
use App\Modules\Modul1\Features\Titles\Data\ProposalStatus;
use App\Modules\Modul1\Features\Titles\Models\TitleProposal;
use App\Modules\Modul1\Features\Titles\Services\TitleProposalService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Halaman /penetapan-pembimbing "Penetapan & Publikasi Pembimbing" (prototipe HTML v6 #/koor/pembimbing,
 * FR-M03-04 AC1–AC5, FR-M03-06):
 *   alur 5 langkah dengan jumlah per langkah;
 *   A. Perlu validasi — dosen pengambil + beban/kuota; Setujui (Pembimbing 1, opsional Pembimbing 2) atau Tolak dengan catatan;
 *   B. Siap dipublikasikan — pilih kelompok lalu publikasikan pembimbing sekaligus;
 *   C. Sudah dipublikasikan — bimbingan aktif.
 */
final class SupervisorValidations extends Component
{
    /** @var array<int|string, int|string|null> proposalId => id Pembimbing 2 */
    public array $secondary = [];

    /** @var array<int|string, string> proposalId => alasan melebihi kuota (FR-M03-06) */
    public array $quotaReason = [];

    /** @var list<int|string> kelompok yang dicentang di bagian B */
    public array $selected = [];

    public string $note = '';

    public ?int $periodId = null;

    /** Tab aktif: validasi | publikasi | terbit | menunggu ('' = otomatis, bagian pertama yang berisi). */
    #[Url(as: 'tab', except: '')]
    public string $tab = '';

    public ?string $notice = null;

    /** @var list<string> */
    public array $problems = [];

    public function mount(PeriodReader $periods): void
    {
        Gate::authorize('viewValidations', TitleProposal::class);
        $this->periodId = $periods->activePeriod((int) auth()->user()->study_program_id)?->id;
    }

    public function approve(int $id, TitleProposalService $proposals, GroupAccessGate $gate): void
    {
        $this->resetFeedback();
        $proposal = $this->authorized($id);
        $secondaryId = ($this->secondary[$id] ?? null) ? (int) $this->secondary[$id] : null;

        try {
            $proposals->approveSupervisor($proposal, auth()->user(), $secondaryId, trim($this->quotaReason[$id] ?? '') ?: null);
            $this->notice = $gate->summary($proposal->ta_group_id)->name.": {$proposal->selector?->name} ditetapkan sebagai Pembimbing 1. "
                .'Kelompok pindah ke bagian B dan siap dipublikasikan.';
            unset($this->secondary[$id], $this->quotaReason[$id]);
            $this->dispatch('tutup-modal', 'setujui-'.$id);
        } catch (RuleViolationException $e) {
            $this->problems = [$e->getMessage(), ...array_map(fn ($r) => $r->message, $e->reasons)];
        } catch (ValidationException $e) {
            $this->problems = array_values($e->validator->errors()->all());
        }
    }

    public function reject(int $id, TitleProposalService $proposals): void
    {
        $this->resetFeedback();
        $proposal = $this->authorized($id);
        $data = $this->validate(['note' => ['required', 'string', 'min:5', 'max:1000']], [
            'note.required' => 'Catatan wajib diisi saat menolak.',
        ], ['note' => 'catatan']);
        try {
            $proposals->rejectSupervisor($proposal, auth()->user(), $data['note']);
            $this->notice = "Pilihan dosen untuk \"{$proposal->title}\" ditolak; usulan kembali terbuka untuk dosen lain.";
            $this->dispatch('tutup-modal', 'tolak-'.$id);
        } catch (RuleViolationException $e) {
            $this->problems = [$e->getMessage(), ...array_map(fn ($r) => $r->message, $e->reasons)];
        }
        $this->reset('note');
    }

    /** Publikasi pembimbing kelompok yang dicentang (FR-M03-04 AC4). */
    public function publishSelected(SupervisorAssignmentService $supervisors, GroupAccessGate $gate): void
    {
        Gate::authorize('viewValidations', TitleProposal::class);
        $this->resetFeedback();
        $ids = array_values(array_map('intval', $this->selected));
        if ($ids === []) {
            $this->problems = ['Centang minimal satu kelompok yang akan dipublikasikan.'];

            return;
        }

        $result = $supervisors->publishMany((int) auth()->user()->study_program_id, $ids);
        $names = array_map(fn (int $g) => $gate->summary($g)->name, $result['published']);
        if ($names !== []) {
            $this->notice = 'Pembimbing dipublikasikan: '.implode(', ', $names).'. Bimbingan sudah aktif; anggota dan pembimbing diberi tahu.';
        }
        $this->problems = array_map(fn ($s) => $s['message'], $result['skipped']);
        $this->selected = [];
    }

    public function render(GroupAccessGate $gate, GroupReader $groupReader, SupervisorAssignmentService $supervisors): View
    {
        $programId = (int) auth()->user()->study_program_id;
        $ids = $this->periodId !== null ? $groupReader->groupIdsInProgram($programId, $this->periodId) : [];
        $summaries = collect($ids)->map(fn (int $id) => $gate->summary($id));

        $active = TitleProposal::query()->whereIn('ta_group_id', $ids)
            ->whereIn('status', ProposalStatus::activeValues())
            ->with(['selector:id,name', 'topic:id,title'])
            ->orderBy('submitted_at')->orderBy('id')->get();

        $queue = $active->filter(fn (TitleProposal $p) => $p->status === ProposalStatus::Selected)->values();
        $ready = $summaries->filter(fn (GroupSummary $g) => $g->currentTitle !== null && ! $g->supervisorsPublished)->values();
        $published = $summaries->filter(fn (GroupSummary $g) => $g->supervisorsPublished)->values();
        // Ringkasan kelompok baru memuat pembimbing setelah dipublikasikan (aturan akses), jadi ambil penetapannya langsung.
        $assigned = $supervisors->assignedSupervisors($ready->concat($published)->map(fn (GroupSummary $g) => $g->id)->all());
        $supervisorsOf = fn (GroupSummary $g) => $assigned[$g->id] ?? [];

        if (! in_array($this->tab, ['validasi', 'publikasi', 'terbit', 'menunggu'], true)) {
            $this->tab = $queue->isNotEmpty() ? 'validasi' : ($ready->isNotEmpty() ? 'publikasi' : ($published->isNotEmpty() ? 'terbit' : 'menunggu'));
        }

        return view('modul1-titles::livewire.supervisor-validations', [
            'flow' => [
                'menunggu' => $active->filter(fn (TitleProposal $p) => $p->status === ProposalStatus::PendingLecturer)->count(),
                'validasi' => $queue->count(),
                'siap' => $ready->count(),
            ],
            'queue' => $queue,
            // Prototipe v6: "Menunggu dosen memilih (n)" — usulan terkirim yang belum diambil dosen.
            'waiting' => $active->filter(fn (TitleProposal $p) => $p->status === ProposalStatus::PendingLecturer)->values(),
            'ready' => $ready,
            'published' => $published,
            'names' => $summaries->mapWithKeys(fn (GroupSummary $g) => [$g->id => $g->name]),
            'loads' => $queue->mapWithKeys(fn (TitleProposal $p) => [$p->id => $supervisors->loadFor((int) $p->selected_by, $p->ta_group_id)]),
            'supervisorsOf' => $supervisorsOf,
            'lecturers' => User::query()->where('account_type', AccountType::Lecturer->value)
                ->where('is_active', true)->where('study_program_id', $programId)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    private function authorized(int $id): TitleProposal
    {
        $proposal = TitleProposal::query()->with('selector:id,name')->findOrFail($id);
        Gate::authorize('validate', $proposal);

        return $proposal;
    }

    private function resetFeedback(): void
    {
        $this->notice = null;
        $this->problems = [];
    }
}
