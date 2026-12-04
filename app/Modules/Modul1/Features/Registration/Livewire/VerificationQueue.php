<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Registration\Livewire;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Modules\Modul1\Features\Registration\Models\TaRegistration;
use App\Modules\Modul1\Features\Registration\Services\RegistrationScope;
use App\Modules\Modul1\Features\Registration\Services\RegistrationSubmissionService;
use App\Modules\Modul1\Features\Registration\Services\RegistrationVerificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Antrean & verifikasi kelayakan (Figma K02 Koordinator TA; B03 BAAF hanya melihat).
 * Keputusan lewat RegistrationVerificationService::verify (FR-M02-03).
 */
final class VerificationQueue extends Component
{
    use WithPagination;

    public string $status = 'pending';

    public string $search = '';

    public string $program = '';

    public ?int $openId = null;

    /** @var array<int, array{check_result: string, needs_fix: bool}> per eligibility_requirement_id */
    public array $checks = [];

    public string $decision = 'eligible';

    public string $reason = '';

    public ?string $notice = null;

    public ?string $problem = null;

    public function mount(): void
    {
        Gate::authorize('viewAny', TaRegistration::class);
    }

    public function updating(string $field): void
    {
        if (in_array($field, ['status', 'search', 'program'], true)) {
            $this->resetPage();
        }
    }

    public function open(int $id, RegistrationVerificationService $service): void
    {
        $r = TaRegistration::query()->findOrFail($id);
        Gate::authorize('view', $r);
        $service->load($r);
        $this->openId = $r->id;
        $this->checks = [];
        foreach ($r->items as $item) {
            $this->checks[$item->eligibility_requirement_id] = [
                'check_result' => $item->check_result ?? RegistrationSubmissionService::suggestion($item->requirement, $item) ?? 'met',
                'needs_fix' => (bool) $item->needs_fix,
            ];
        }
        $this->decision = collect($this->checks)->contains('check_result', 'not_met') ? 'needs_fix' : 'eligible';
        $this->reason = '';
        $this->resetValidation();
    }

    public function close(): void
    {
        $this->reset(['openId', 'checks', 'decision', 'reason']);
    }

    public function decide(RegistrationVerificationService $service): void
    {
        $this->notice = $this->problem = null;
        $r = TaRegistration::query()->findOrFail((int) $this->openId);
        Gate::authorize('verify', $r);

        $items = collect($this->checks)->map(fn ($c, $id) => [
            'eligibility_requirement_id' => (int) $id,
            'check_result' => $c['check_result'],
            'needs_fix' => (bool) ($c['needs_fix'] ?? false),
        ])->values()->all();

        try {
            $result = $service->verify($r, Auth::user(), $this->decision, $items, $this->reason !== '' ? $this->reason : null);
        } catch (RuleViolationException $e) {
            $this->problem = $e->getMessage();

            return;
        } catch (ValidationException $e) {
            $this->problem = collect($e->errors())->flatten()->implode(' ');

            return;
        }
        $label = ['eligible' => 'Layak', 'needs_fix' => 'Perlu perbaikan', 'ineligible' => 'Tidak layak'][$this->decision];
        $this->notice = "Pendaftaran {$result->student->name} diputuskan: {$label}. Mahasiswa mendapat notifikasi.";
        $this->close();
    }

    public function render(RegistrationVerificationService $service, RegistrationScope $scope): View
    {
        $user = Auth::user();
        $periodIds = $scope->periodIdsFor($user, $this->program !== '' ? (int) $this->program : null);
        $rows = TaRegistration::query()
            ->with('student:id,username,name,class,study_program_id')
            ->when($periodIds !== null, fn ($q) => $q->whereIn('academic_period_id', $periodIds ?: [0]))
            ->when($this->status !== 'all', fn ($q) => $q->where('status', $this->status), fn ($q) => $q->where('status', '<>', 'draft'))
            ->when($this->search !== '', fn ($q) => $q->whereHas('student', fn ($s) => $s->where('name', 'ilike', "%{$this->search}%")->orWhere('username', 'ilike', "%{$this->search}%")))
            ->orderBy('submitted_at')->orderBy('id')
            ->paginate(20);

        $counts = TaRegistration::query()
            ->when($periodIds !== null, fn ($q) => $q->whereIn('academic_period_id', $periodIds ?: [0]))
            ->where('status', '<>', 'draft')->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        $open = $this->openId ? $service->load(TaRegistration::query()->findOrFail($this->openId)) : null;
        $fileNames = $open ? DB::table('files')->whereIn('id', $open->items->pluck('proof_file_id')->filter()->all() ?: [0])->pluck('original_name', 'id') : collect();

        return view('modul1-registration::livewire.verification-queue', [
            'rows' => $rows,
            'counts' => $counts,
            'open' => $open,
            'fileNames' => $fileNames,
            'canVerify' => $open ? Gate::allows('verify', $open) : $user->isCoordinator(),
            'isBaaf' => $user->isBaaf(),
            'programs' => DB::table('study_programs')->orderBy('code')->pluck('code', 'id'),
            'programOf' => fn (TaRegistration $r) => $scope->programOf($r),
        ]);
    }
}
