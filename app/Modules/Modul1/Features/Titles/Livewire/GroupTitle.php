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

/** Judul kelompok (FR-M03-03, -08; topik dosen M03-01): usulan, ganti judul (diputuskan pembimbing), riwayat. */
final class GroupTitle extends Component
{
    #[Locked]
    public int $groupId;

    public string $title = '';

    public string $description = '';

    public string $field = '';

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
        $data = $this->validate(TitleProposalRequest::rulesFor(), [], TitleProposalRequest::attributesFor());

        try {
            $proposals->submit($group, auth()->user(), $data);
        } catch (RuleViolationException $e) {
            $this->problems = [$e->getMessage(), ...array_map(fn ($r) => $r->message, $e->reasons)];

            return;
        }
        $this->reset(['title', 'description', 'field']);
        $this->notice = 'Usulan judul terkirim. Dosen prodi dapat mengambilnya.';
    }

    public function useTopic(int $topicId, TopicService $topics): void
    {
        $t = $topics->open($this->group()->studyProgramId)->firstWhere('id', $topicId);
        abort_if($t === null, 404);
        [$this->title, $this->field, $this->description] = [$t->title, $t->field, $t->description];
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
            'canSubmit' => $canSubmit,
            'changes' => $changes->forGroup($group->id),
            'canRequestChange' => $isMember && $group->currentTitle !== null && $group->supervisorsPublished,
            'canDecide' => $changes->canDecide($group->id, (int) auth()->id()),
            'topics' => $canSubmit && ! $hasActive && $group->currentTitle === null ? $topics->open($group->studyProgramId) : collect(),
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
