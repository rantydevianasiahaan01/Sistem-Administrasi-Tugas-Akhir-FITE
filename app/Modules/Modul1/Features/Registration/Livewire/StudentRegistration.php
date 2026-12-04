<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Registration\Livewire;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Modules\Modul1\Features\Registration\Models\TaRegistration;
use App\Modules\Modul1\Features\Registration\Services\RegistrationSubmissionService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Pendaftaran TA mahasiswa (Figma M02 · Status & Riwayat Kelayakan, FR-M02-01…04). */
final class StudentRegistration extends Component
{
    use WithFileUploads;

    /** @var array<int, array{value: ?string, selected_alternative: ?string}> isian per eligibility_requirement_id */
    public array $values = [];

    /** @var array<int, mixed> berkas bukti baru per eligibility_requirement_id */
    public array $proofs = [];

    public ?string $notice = null;

    public ?string $problem = null;

    public function mount(RegistrationSubmissionService $service): void
    {
        abort_unless(Auth::user()?->account_type?->value === 'student', 403);
        $this->loadValues($service->currentFor(Auth::user(), create: false));
    }

    public function saveDraft(RegistrationSubmissionService $service): void
    {
        $this->persist($service);
        if ($this->problem === null) {
            $this->notice = 'Draf disimpan.';
        }
    }

    public function submit(RegistrationSubmissionService $service): void
    {
        $r = $this->persist($service);
        if ($r === null) {
            return;
        }
        try {
            $wasFix = $r->status === 'needs_fix';
            $service->submit($r, Auth::user());
            $this->notice = $wasFix ? 'Pendaftaran diajukan ulang. Koordinator TA akan memeriksa perbaikan Anda.' : 'Pendaftaran diajukan. Tunggu verifikasi Koordinator TA.';
        } catch (RuleViolationException $e) {
            $this->problem = $e->getMessage();
        }
    }

    public function render(RegistrationSubmissionService $service, PeriodReader $periods): View
    {
        $user = Auth::user();
        $r = $service->currentFor($user, create: false);
        $period = $user->study_program_id ? $periods->activePeriod($user->study_program_id) : null;
        $fileNames = $r ? DB::table('files')->whereIn('id', $r->items->pluck('proof_file_id')->filter()->all() ?: [0])->pluck('original_name', 'id') : collect();
        $deciders = $r ? DB::table('users')->whereIn('id', array_filter([$r->decided_by]))->pluck('name', 'id') : collect();
        $groupCode = DB::table('group_members as gm')->join('ta_groups as g', 'g.id', '=', 'gm.ta_group_id')
            ->where('gm.student_id', $user->id)->orderByDesc('g.id')->value('g.name');

        return view('modul1-registration::livewire.student-registration', [
            'r' => $r,
            'period' => $period,
            'editable' => $r !== null && $service->isEditable($r),
            'fileNames' => $fileNames,
            'decider' => $r?->decided_by ? ($deciders[$r->decided_by] ?? null) : null,
            'groupCode' => $groupCode,
        ]);
    }

    private function persist(RegistrationSubmissionService $service): ?TaRegistration
    {
        $this->notice = $this->problem = null;
        $r = $service->currentFor(Auth::user());
        if ($r === null) {
            $this->problem = 'Belum ada periode aktif untuk prodi Anda.';

            return null;
        }
        $input = [];
        foreach ($this->values as $reqId => $v) {
            $input[(int) $reqId] = $v + ['proof' => $this->proofs[$reqId] ?? null];
        }
        try {
            $r = $service->save($r, Auth::user(), $input);
        } catch (RuleViolationException $e) {
            $this->problem = $e->getMessage();

            return null;
        }
        $this->proofs = [];
        $this->loadValues($r);

        return $r;
    }

    private function loadValues(?TaRegistration $r): void
    {
        $this->values = [];
        foreach ($r?->items ?? [] as $item) {
            $this->values[$item->eligibility_requirement_id] = ['value' => $item->value, 'selected_alternative' => $item->selected_alternative];
        }
    }
}
