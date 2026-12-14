<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Titles\Livewire;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Modules\Modul1\Features\Titles\Http\Requests\TitleProposalRequest;
use App\Modules\Modul1\Features\Titles\Models\TitleChangeRequest;
use App\Modules\Modul1\Features\Titles\Models\TitleProposal;
use App\Modules\Modul1\Features\Titles\Services\TitleChangeService;
use App\Modules\Modul1\Features\Titles\Services\TitleProposalService;
use App\Modules\Modul1\Features\Titles\Services\TopicService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Judul kelompok (FR-M03-03, -08; topik dosen M03-01): usulan, ganti judul (diputuskan pembimbing), riwayat. */
final class GroupTitle extends Component
{
    use WithFileUploads;

    #[Locked]
    public int $groupId;

    public string $title = '';

    public string $description = '';

    public string $field = '';

    /** Proposal singkat (PDF, wajib) — masukan 7 Des 2026. */
    public $proposal = null;

    /** Topik dosen yang diambil; null = judul usulan kelompok sendiri. */
    public ?int $topicId = null;

    public ?string $notice = null;

    /** @var list<string> */
    public array $problems = [];

    public string $newTitle = '';

    public string $newScope = '';

    public string $changeReason = '';

    public ?int $rejectId = null;

    public string $rejectNote = '';

    public function mount(int $groupId): void
    {
        $this->groupId = $groupId;
        Gate::authorize('viewForGroup', [TitleProposal::class, $this->group()]);
    }

    public function submit(TitleProposalService $proposals): void
    {
        $group = $this->group();
        Gate::authorize('create', [TitleProposal::class, $group]);
        $this->notice = null;
        $this->problems = [];
        $rules = TitleProposalRequest::rulesFor();
        unset($rules['topic_id']);
        $data = $this->validate($rules, [
            'proposal.required' => 'Lampirkan proposal dalam format PDF.',
            'proposal.mimes' => 'Proposal harus berformat PDF.',
            'proposal.max' => 'Ukuran proposal maksimal 10 MB.',
        ], TitleProposalRequest::attributesFor());

        try {
            $proposals->submit($group, auth()->user(), $data, $this->proposal, $this->topicId);
        } catch (ValidationException $e) {
            foreach ($e->errors() as $k => $m) {
                $this->addError($k === 'topic' ? 'topicId' : $k, $m[0]);
            }

            return;
        } catch (RuleViolationException $e) {
            $this->problems = [$e->getMessage(), ...array_map(fn ($r) => $r->message, $e->reasons)];

            return;
        }
        $fromTopic = $this->topicId !== null;
        $this->reset(['title', 'description', 'field', 'proposal', 'topicId']);
        $this->notice = $fromTopic
            ? 'Usulan terkirim ke dosen pemilik topik. Proposal dapat dipratinjau dosen tersebut.'
            : 'Usulan judul terkirim. Semua dosen prodi dapat melihat dan mengambilnya.';
    }

    /** Ambil topik dosen: judul/bidang/deskripsi diisi dari topik dan usulan hanya dikirim ke dosen pemilik topik. */
    public function useTopic(int $topicId, TopicService $topics): void
    {
        $t = $topics->open($this->group()->studyProgramId)->firstWhere('id', $topicId);
        abort_if($t === null, 404);
        [$this->title, $this->field, $this->description, $this->topicId] = [$t->title, (string) $t->field, (string) $t->description, $t->id];
        $this->resetErrorBag();
    }

    /** Batal mengambil topik: kembali ke usulan judul sendiri. */
    public function clearTopic(): void
    {
        $this->reset(['title', 'description', 'field', 'topicId']);
    }

    public function requestChange(TitleChangeService $changes): void
    {
        $this->guard(fn () => $changes->request($this->groupId, (int) auth()->id(),
            ['new_title' => $this->newTitle, 'new_scope' => $this->newScope, 'reason' => $this->changeReason]),
            'Pengajuan ganti judul terkirim ke pembimbing.', ['new_title' => 'newTitle', 'reason' => 'changeReason']);
        if ($this->getErrorBag()->isEmpty() && $this->problems === []) {
            $this->reset('newTitle', 'newScope', 'changeReason');
        }
    }

    public function approveChange(int $id, TitleChangeService $changes): void
    {
        $this->guard(fn () => $changes->approve($this->change($id), (int) auth()->id()), 'Ganti judul disetujui. Judul kelompok diperbarui.');
    }

    public function startRejectChange(int $id): void
    {
        [$this->rejectId, $this->rejectNote] = [$id, ''];
        $this->dispatch('buka-modal', 'tolak-ganti-judul');
    }

    public function rejectChange(TitleChangeService $changes): void
    {
        $this->guard(fn () => $changes->reject($this->change((int) $this->rejectId), (int) auth()->id(), $this->rejectNote),
            'Pengajuan ganti judul ditolak.', ['note' => 'rejectNote']);
        if ($this->getErrorBag()->isEmpty()) {
            $this->dispatch('tutup-modal', 'tolak-ganti-judul');
        }
    }

    public function render(TitleProposalService $proposals, TitleChangeService $changes, TopicService $topics): View
    {
        $group = $this->group();
        $history = $proposals->forGroup($group->id);
        $isMember = app(GroupAccessGate::class)->isMember($group->id, (int) auth()->id());
        $hasActive = $proposals->activeFor($group->id) !== null;
        $canSubmit = Gate::allows('create', [TitleProposal::class, $group]);

        return view('modul1-titles::livewire.group-title', [
            'group' => $group,
            'history' => $history,
            'hasActive' => $hasActive,
            'isMember' => $isMember, // mahasiswa anggota: nama dosen pemilik topik disembunyikan
            'canSubmit' => $canSubmit,
            'changes' => $changes->forGroup($group->id),
            'canRequestChange' => $isMember && $group->currentTitle !== null && $group->supervisorsPublished,
            'canDecide' => $changes->canDecide($group->id, (int) auth()->id()),
            'topics' => $canSubmit && ! $hasActive && $group->currentTitle === null ? $topics->available($group->studyProgramId, $group->id) : collect(),
            'chosenTopic' => $this->topicId !== null ? $topics->open($group->studyProgramId)->firstWhere('id', $this->topicId) : null,
        ]);
    }

    /** @param array<string, string> $map */
    private function guard(callable $fn, string $notice, array $map = []): void
    {
        $this->notice = null;
        $this->problems = [];
        $this->resetErrorBag();
        try {
            $fn();
        } catch (ValidationException $e) {
            foreach ($e->errors() as $k => $m) {
                $this->addError($map[$k] ?? $k, $m[0]);
            }

            return;
        } catch (RuleViolationException $e) {
            $this->problems = array_map(fn ($r) => $r->message, $e->reasons) ?: [$e->getMessage()];

            return;
        }
        $this->notice = $notice;
    }

    private function change(int $id): TitleChangeRequest
    {
        return TitleChangeRequest::query()->where('ta_group_id', $this->groupId)->findOrFail($id);
    }

    private function group(): GroupSummary
    {
        return app(GroupAccessGate::class)->summary($this->groupId);
    }
}
