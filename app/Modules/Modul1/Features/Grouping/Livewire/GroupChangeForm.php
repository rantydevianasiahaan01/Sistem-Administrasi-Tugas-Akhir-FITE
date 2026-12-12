<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grouping\Livewire;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\Grouping\Models\GroupChangeRequest;
use App\Modules\Modul1\Features\Grouping\Services\GroupChangeService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Ruang kelompok · Pengajuan perubahan (FR-M03-09): anggota/pembimbing mengajukan ganti pembimbing atau anggota. */
final class GroupChangeForm extends Component
{
    #[Locked]
    public int $groupId;

    public string $type = 'supervisor_change';

    public string $role = 'supervisor_1';

    public string $lecturerId = '';

    public string $action = 'remove';

    public string $studentId = '';

    public string $reason = '';

    public string $notice = '';

    public function mount(int $groupId): void
    {
        $this->groupId = $groupId;
    }

    public function ajukan(GroupChangeService $svc): void
    {
        $this->notice = '';
        $this->resetErrorBag();
        $proposal = $this->type === 'supervisor_change' ? ['role' => $this->role, 'lecturer_id' => $this->lecturerId]
            : ['action' => $this->action, 'student_id' => $this->studentId];
        try {
            $svc->request($this->groupId, (int) Auth::id(), $this->type, $proposal, $this->reason);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        } catch (RuleViolationException $e) {
            $this->addError('proposal', $e->reasons[0]->message ?? $e->getMessage());

            return;
        }
        $this->reset('lecturerId', 'studentId', 'reason');
        $this->notice = 'Pengajuan terkirim ke Koordinator TA.';
    }

    public function render(GroupChangeService $svc, GroupAccessGate $gate): View
    {
        $g = $gate->summary($this->groupId);
        $uid = (int) Auth::id();
        $canRequest = $g->supervisorsPublished && ($gate->isMember($g->id, $uid) || $gate->isPrimarySupervisor($g->id, $uid) || $gate->isSecondarySupervisor($g->id, $uid));
        $lecturers = $canRequest ? User::query()->where('account_type', AccountType::Lecturer)->where('study_program_id', $g->studyProgramId)
            ->where('is_active', true)->orderBy('name')->get(['id', 'name']) : collect();
        // Dosen yang sedang memegang posisi yang akan diganti tidak ditawarkan sebagai penggantinya sendiri.
        $holder = collect($g->lecturers)->first(fn ($l) => $l->role === ($this->role === 'supervisor_2' ? GroupRole::SecondarySupervisor : GroupRole::PrimarySupervisor));
        if ($holder !== null) {
            $lecturers = $lecturers->reject(fn ($u) => $u->id === $holder->lecturerId)->values();
        }
        $candidates = $canRequest && $this->type === 'member_change' && $this->action === 'add'
            ? DB::table('ta_registrations as r')->join('users as u', 'u.id', '=', 'r.student_id')
                ->where('r.academic_period_id', $g->periodId)->where('r.status', 'eligible')
                ->whereNotExists(fn ($q) => $q->from('group_members as m')->join('ta_groups as tg', 'tg.id', '=', 'm.ta_group_id')
                    ->whereColumn('m.student_id', 'r.student_id')->where('m.is_active', true)->where('tg.academic_period_id', $g->periodId))
                ->orderBy('u.name')->get(['u.id', 'u.name', 'u.username'])
            : collect();

        return view('modul1-grouping::livewire.group-change-form', [
            'group' => $g, 'canRequest' => $canRequest, 'visible' => $canRequest || $gate->isCoordinatorOf($g->id, $uid) || $gate->isMember($g->id, $uid), 'lecturers' => $lecturers, 'candidates' => $candidates,
            'history' => $svc->forGroup($g->id), 'svc' => $svc, 'types' => GroupChangeRequest::TYPES,
        ]);
    }
}
