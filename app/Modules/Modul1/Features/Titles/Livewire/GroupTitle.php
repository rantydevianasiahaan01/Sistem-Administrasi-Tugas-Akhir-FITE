<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Titles\Livewire;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Modules\Modul1\Features\Titles\Http\Requests\TitleProposalRequest;
use App\Modules\Modul1\Features\Titles\Models\TitleProposal;
use App\Modules\Modul1\Features\Titles\Services\TitleProposalService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Judul kelompok (FR-M03-03): anggota mengajukan usulan; anggota dan Koordinator melihat riwayat. */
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

    public function render(TitleProposalService $proposals): View
    {
        $group = $this->group();
        $history = $proposals->forGroup($group->id);

        return view('modul1-titles::livewire.group-title', [
            'group' => $group,
            'history' => $history,
            'hasActive' => $proposals->activeFor($group->id) !== null,
            'canSubmit' => Gate::allows('create', [TitleProposal::class, $group]),
        ]);
    }

    private function group(): GroupSummary
    {
        return app(GroupAccessGate::class)->summary($this->groupId);
    }
}
