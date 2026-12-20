<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Registration\Livewire;

use App\Contracts\Modul1\Common\ContractException;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Models\User;
use App\Modules\Modul1\Features\Registration\Models\EligibilityRequirement;
use App\Modules\Modul1\Features\Registration\Models\TaRegistration;
use App\Modules\Modul1\Features\Registration\Services\RegistrationPresenter;
use App\Modules\Modul1\Features\Registration\Services\RegistrationScope;
use App\Modules\Modul1\Features\Registration\Services\RegistrationWindow;
use App\Modules\Modul1\Features\Registration\Services\StudentRegistrationService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Halaman /pendaftaran (FR-M02-01, -02, -04; Route API §6 halaman web). Mahasiswa membuat draf,
 * mengisi nilai per syarat, mengunggah bukti, lalu mengajukan; saat Perlu perbaikan hanya item
 * bertanda yang terbuka dan pengajuan ulang dilakukan di sini. Aturan di StudentRegistrationService.
 */
final class RegistrationForm extends Component
{
    use WithFileUploads;

    /** @var array<int|string, string|null> id syarat → nilai */
    public array $values = [];

    /** @var array<int|string, string|null> id syarat → alternatif terpilih */
    public array $alternatives = [];

    /** @var array<int|string, mixed> id syarat → TemporaryUploadedFile */
    public array $uploads = [];

    public ?string $notice = null;

    public ?string $problem = null;

    public function mount(StudentRegistrationService $service): void
    {
        Gate::authorize('create', TaRegistration::class);
        $this->fillFrom($service->current($this->user()));
    }

    public function createDraft(StudentRegistrationService $service): void
    {
        $this->run(function () use ($service) {
            $this->fillFrom($service->create($this->user()));

            return 'Draf pendaftaran dibuat. Lengkapi isian dan bukti, lalu ajukan.';
        });
    }

    public function save(StudentRegistrationService $service): void
    {
        $this->run(function () use ($service) {
            $this->persist($service);

            return 'Draf disimpan.';
        });
    }

    public function submit(StudentRegistrationService $service): void
    {
        $this->run(function () use ($service) {
            $existing = $service->current($this->user());
            if ($existing !== null && ! in_array($existing->status, ['draft', 'needs_fix'], true)) {
                // DEF-M02-003: pesan ajukan ulang hanya untuk pendaftaran yang pernah dikembalikan (Perlu perbaikan);
                // selain itu memakai aturan pengajuan pertama ("Hanya draf yang dapat diajukan.").
                $pernahDikembalikan = collect($existing->decision_history ?? [])->contains(fn ($h) => ($h['decision'] ?? null) === 'needs_fix');
                $pernahDikembalikan ? $service->resubmit($existing, $this->user()) : $service->submit($existing, $this->user());
            }
            // Isian disimpan lebih dulu (tidak hilang bila pengajuan ditolak karena belum lengkap).
            $r = $this->persist($service);
            $r->status === 'needs_fix' ? $service->resubmit($r, $this->user()) : $service->submit($r, $this->user());

            return 'Pendaftaran diajukan. Koordinator TA akan memverifikasi kelayakan Anda.';
        });
    }

    public function removeEvidence(int $itemId, StudentRegistrationService $service): void
    {
        $this->run(function () use ($itemId, $service) {
            $r = $this->registration();
            $item = $r->items()->findOrFail($itemId);
            $service->removeEvidence($r, $this->user(), $item);

            return 'Bukti dihapus.';
        });
    }

    public function render(StudentRegistrationService $service, RegistrationPresenter $presenter, RegistrationScope $scope, RegistrationWindow $window): View
    {
        $user = $this->user();
        $period = $scope->activePeriodOf($user);
        $r = $service->current($user);

        return view('modul1-registration::livewire.registration-form', [
            'period' => $period,
            'window' => $period !== null ? $window->state($period->id) : null,
            'registration' => $r !== null ? $presenter->present($r, $user) : null,
            'requirements' => $period === null ? collect() : EligibilityRequirement::query()
                ->where('study_program_id', $user->study_program_id)->where('academic_period_id', $period->id)
                ->where('is_active', true)->orderBy('id')->get(),
            'maxMb' => StudentRegistrationService::evidenceRule()->maxSizeMb,
            'student' => $user,
            'programCode' => $user->study_program_id !== null ? app(PeriodReader::class)->studyProgram($user->study_program_id)->code : null,
        ]);
    }

    /** Simpan nilai item yang boleh diubah lalu unggah bukti yang dipilih. */
    private function persist(StudentRegistrationService $service): TaRegistration
    {
        $r = $this->registration();
        $items = $r->items()->get()
            ->filter(fn ($i) => $r->status === 'draft' || $i->needs_fix)
            ->map(fn ($i) => [
                'eligibility_requirement_id' => $i->eligibility_requirement_id,
                'value' => $this->values[$i->eligibility_requirement_id] ?? null,
                'selected_alternative' => $this->alternatives[$i->eligibility_requirement_id] ?? null,
            ])->values()->all();
        if ($items !== []) {
            $service->saveItems($r, $this->user(), $items);
        }
        foreach ($this->uploads as $reqId => $file) {
            if ($file !== null) {
                $service->attachEvidence($r, $this->user(), (int) $reqId, $file, null, null);
            }
        }
        $this->uploads = [];

        return $r->refresh();
    }

    private function run(callable $action): void
    {
        $this->notice = $this->problem = null;
        $this->resetErrorBag();
        try {
            $this->notice = $action();
        } catch (ValidationException $e) {
            $this->problem = collect($e->errors())->flatten()->implode(' ');
        } catch (ContractException $e) {
            $this->problem = trim($e->getMessage().' '.collect($e->reasons)->pluck('message')->implode(' '));
        }
    }

    private function fillFrom(?TaRegistration $r): void
    {
        if ($r === null) {
            return;
        }
        foreach ($r->items()->get() as $i) {
            $this->values[$i->eligibility_requirement_id] = $i->value;
            $this->alternatives[$i->eligibility_requirement_id] = $i->selected_alternative;
        }
    }

    /**
     * Pendaftaran milik mahasiswa. Figma M-01a: formulir tampil sejak awal (tanpa tombol "Mulai"), jadi draf
     * dibuat otomatis saat pertama kali Simpan Draf / Kirim.
     */
    private function registration(): TaRegistration
    {
        $service = app(StudentRegistrationService::class);

        return $service->current($this->user()) ?? $service->create($this->user());
    }

    private function user(): User
    {
        /** @var User */
        return Auth::user();
    }
}
