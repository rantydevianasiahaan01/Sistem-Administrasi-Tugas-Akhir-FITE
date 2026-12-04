<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\UserManagement\Livewire;

use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\UserManagement\Models\CoordinatorAccountHolder;
use App\Modules\Modul1\Features\UserManagement\Services\UserAccountService;
use App\Shared\Support\TanggalWib;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Tab "Pemegang akun Koordinator" di /kelola/akun (Route API v3 §4.2 coordinator-holders).
 * Akun Koordinator TA terpisah per prodi (R1); saat Koordinator berganti, BAAF mencatat dosen
 * pemegang baru tanpa membuat akun baru. Pemegang lama ditutup otomatis oleh service.
 */
final class CoordinatorHolders extends Component
{
    public ?int $accountId = null;

    public ?int $lecturerId = null;

    public string $startedAt = '';

    public ?string $notice = null;

    public ?string $problem = null;

    public function mount(): void
    {
        Gate::authorize('viewAny', User::class);
    }

    public function openAssign(int $id): void
    {
        $account = $this->findCoordinator($id);
        $this->notice = null;
        $this->problem = null;
        $this->resetValidation();
        $this->accountId = $account->id;
        $this->lecturerId = null;
        $this->startedAt = CarbonImmutable::today()->toDateString();
    }

    public function closeModal(): void
    {
        $this->reset(['accountId', 'lecturerId', 'startedAt']);
        $this->resetValidation();
    }

    public function assign(UserAccountService $accounts): void
    {
        $account = $this->findCoordinator((int) $this->accountId);
        $this->validate([
            'lecturerId' => ['required', 'integer'],
            'startedAt' => ['required', 'date'],
        ], [
            'lecturerId.required' => 'Pilih dosen pemegang.',
            'startedAt.required' => 'Isi tanggal mulai.',
        ]);

        try {
            $holder = $accounts->assignCoordinatorHolder(
                $account, (int) $this->lecturerId, CarbonImmutable::parse($this->startedAt), $this->actor(),
            );
        } catch (ValidationException $e) {
            foreach ($e->errors() as $key => $messages) {
                $field = ['lecturer_id' => 'lecturerId', 'started_at' => 'startedAt'][$key] ?? null;
                if ($field !== null) {
                    $this->addError($field, $messages[0]);
                } else {
                    $this->problem = $messages[0];
                }
            }

            return;
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? null) !== '23505') {
                throw $e;
            }
            $this->problem = 'Akun ini sudah punya pemegang aktif lain. Muat ulang halaman lalu coba lagi.';

            return;
        }

        $name = User::query()->whereKey($holder->lecturer_id)->value('name');
        $this->notice = "Pemegang akun {$account->username} sekarang {$name} (mulai ".TanggalWib::tanggal($this->startedAt).').';
        $this->closeModal();
    }

    public function render(): View
    {
        $programs = collect(app(PeriodReader::class)->studyPrograms(false))->keyBy('id');

        $accounts = User::query()
            ->where('account_type', AccountType::Coordinator->value)
            ->orderBy('username')
            ->get();

        $holders = CoordinatorAccountHolder::query()
            ->whereIn('coordinator_user_id', $accounts->pluck('id'))
            ->orderByDesc('started_at')
            ->get()
            ->groupBy('coordinator_user_id');

        $lecturerNames = User::query()
            ->whereIn('id', $holders->flatten()->pluck('lecturer_id')->unique())
            ->pluck('name', 'id');

        $current = $this->accountId !== null ? $accounts->firstWhere('id', $this->accountId) : null;
        $candidates = $current === null ? collect() : User::query()
            ->where('account_type', AccountType::Lecturer->value)
            ->where('study_program_id', $current->study_program_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'username']);

        return view('modul1-user-management::livewire.coordinator-holders', [
            'accounts' => $accounts,
            'holders' => $holders,
            'lecturerNames' => $lecturerNames,
            'programs' => $programs,
            'current' => $current,
            'candidates' => $candidates,
        ]);
    }

    private function findCoordinator(int $id): User
    {
        $account = User::query()->where('account_type', AccountType::Coordinator->value)->findOrFail($id);
        Gate::authorize('update', $account);

        return $account;
    }

    private function actor(): User
    {
        /** @var User $actor */
        $actor = Auth::user();

        return $actor;
    }
}
