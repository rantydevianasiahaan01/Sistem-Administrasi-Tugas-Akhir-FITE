<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grouping\Livewire;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Modules\Modul1\Features\Grouping\Http\Requests\GroupRequest;
use App\Modules\Modul1\Features\Grouping\Models\Group;
use App\Modules\Modul1\Features\Grouping\Services\GroupNaming;
use App\Modules\Modul1\Features\Grouping\Services\GroupService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

/**
 * Halaman /kelompok/buat (FR-M03-02 AC1–AC3, FR-M03-10 AC1–AC2). Nama terisi usulan
 * berikutnya; anggota dipilih dari mahasiswa Layak yang belum berkelompok.
 */
final class CreateGroup extends Component
{
    public string $name = '';

    /** @var list<int|string> */
    public array $memberIds = [];

    public string $search = '';

    /** @var list<string> */
    public array $problems = [];

    public ?string $notice = null;

    public function mount(GroupService $groups, GroupNaming $naming): void
    {
        Gate::authorize('create', Group::class);
        $this->suggestName($groups, $naming);
    }

    public function save(GroupService $groups, GroupNaming $naming): void
    {
        Gate::authorize('create', Group::class);
        $this->problems = [];
        $this->notice = null;
        $data = $this->validate(GroupRequest::rulesFor('memberIds'), [
            'memberIds.required' => 'Pilih minimal satu anggota.',
            'memberIds.min' => 'Pilih minimal satu anggota.',
        ], GroupRequest::attributesFor('memberIds'));

        $user = Auth::user();
        try {
            $group = $groups->create($user, (int) $user->study_program_id, $data['name'], array_map('intval', $data['memberIds']));
        } catch (RuleViolationException $e) {
            $this->problems = [$e->getMessage(), ...array_map(fn ($r) => $r->message, $e->reasons)];

            return;
        }

        $this->notice = "Kelompok {$group->name} ({$group->official_code}) dibentuk.";
        $this->memberIds = [];
        $this->suggestName($groups, $naming);
    }

    public function render(GroupService $groups): View
    {
        $students = [];
        $problem = null;
        try {
            $period = $groups->activePeriod((int) Auth::user()->study_program_id);
            $students = $groups->availableStudents($period->id);
        } catch (RuleViolationException $e) {
            $problem = $e->reasons[0]->message ?? $e->getMessage();
        }

        $search = mb_strtolower(trim($this->search));
        if ($search !== '') {
            $students = array_values(array_filter($students, fn (array $s) => str_contains(mb_strtolower($s['name'].' '.$s['username']), $search)
                || in_array((string) $s['student_id'], array_map('strval', $this->memberIds), true)));
        }

        return view('modul1-grouping::livewire.create-group', [
            'students' => $students,
            'periodProblem' => $problem,
            'period' => $period ?? null,
        ]);
    }

    private function suggestName(GroupService $groups, GroupNaming $naming): void
    {
        $programId = (int) Auth::user()->study_program_id;
        try {
            $this->name = $naming->nextName($programId, $groups->activePeriod($programId)->id);
        } catch (RuleViolationException) {
            $this->name = '';
        }
    }
}
