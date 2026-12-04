<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\UserManagement\Livewire;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\UserManagement\Services\UserAccountService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Tab "Daftar akun" di /kelola/akun (FR-M00-03, T4-31). Hanya BAAF aktif.
 * Figma: B02 · BAAF · Kelola Akun dan modal B02_01 (Buat akun), B02_02 (Ubah akun),
 * B02_03 (Reset kata sandi), B02_04/B02_05 (Nonaktifkan/Aktifkan).
 * Semua perubahan lewat UserAccountService yang sama dengan API (R7).
 */
final class Accounts extends Component
{
    use WithPagination;

    public const IDENTITY_TYPES = ['KTM' => 'KTM', 'KTP' => 'KTP', 'kartu_pegawai' => 'Kartu pegawai'];

    // Filter (Figma: Cari, Peran, Prodi)
    public string $search = '';

    public string $role = '';

    public string $programId = '';

    // Modal yang terbuka: create | edit | reset | status
    public ?string $modal = null;

    public ?int $targetId = null;

    // Isian Buat/Ubah akun
    public string $name = '';

    public string $username = '';

    public string $roleName = 'mahasiswa';

    public ?int $studyProgramId = null;

    public string $className = '';

    // Isian Reset kata sandi (UC-M00-20/21)
    public string $identityType = 'KTM';

    public bool $identityVerified = false;

    // Umpan balik
    public ?string $notice = null;

    public ?string $problem = null;

    /** Kata sandi awal/sementara: hanya tampil sekali (R9), hilang pada aksi berikutnya. */
    public ?string $secret = null;

    public ?string $secretFor = null;

    public function mount(): void
    {
        Gate::authorize('viewAny', User::class);
    }

    public function updating(string $property): void
    {
        if (in_array($property, ['search', 'role', 'programId'], true)) {
            $this->resetPage();
        }
    }

    public function openCreate(): void
    {
        Gate::authorize('create', User::class);
        $this->resetFeedback();
        $this->resetForm();
        $this->modal = 'create';
    }

    public function openEdit(int $id): void
    {
        $user = $this->findForUpdate($id);
        $this->resetFeedback();
        $this->resetForm();
        $this->targetId = $user->id;
        $this->name = $user->name;
        $this->username = $user->username;
        $this->roleName = (string) $user->account_type->roleName();
        $this->studyProgramId = $user->study_program_id;
        $this->className = (string) $user->class;
        $this->modal = 'edit';
    }

    public function openReset(int $id): void
    {
        $user = $this->findForUpdate($id);
        Gate::authorize('resetPassword', $user);
        $this->resetFeedback();
        $this->resetForm();
        $this->targetId = $user->id;
        $this->modal = 'reset';
    }

    public function openStatus(int $id): void
    {
        $user = $this->findForUpdate($id);
        $this->resetFeedback();
        $this->resetForm();
        $this->targetId = $user->id;
        $this->modal = 'status';
    }

    public function closeModal(): void
    {
        $this->resetForm();
    }

    public function dismissSecret(): void
    {
        $this->secret = null;
        $this->secretFor = null;
    }

    public function storeAccount(UserAccountService $accounts): void
    {
        Gate::authorize('create', User::class);
        $this->resetFeedback();
        $this->username = mb_strtolower(trim($this->username));
        $isBaaf = $this->roleName === 'baaf';

        $this->validate([
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'regex:/^[a-z0-9._-]{3,30}$/', Rule::unique('users', 'username')],
            'roleName' => ['required', Rule::in(AccountType::assignableRoleNames())],
            'studyProgramId' => [Rule::requiredIf(! $isBaaf), 'nullable', 'integer', Rule::in($this->programIds())],
            'className' => ['nullable', 'string', 'max:20'],
        ], $this->validationText(), $this->fieldNames());

        try {
            $created = $accounts->create([
                'name' => trim($this->name),
                'username' => $this->username,
                'role' => $this->roleName,
                'study_program_id' => $isBaaf ? null : $this->studyProgramId,
                'class' => $this->roleName === 'mahasiswa' && trim($this->className) !== '' ? trim($this->className) : null,
            ], $this->actor());
        } catch (RuleViolationException $e) {
            $this->problem = $e->reasons[0]->message ?? $e->getMessage();

            return;
        }

        $this->secret = $created->plainPassword;
        $this->secretFor = $created->user->username;
        $this->notice = "Akun {$created->user->name} dibuat.";
        $this->resetForm();
    }

    public function saveChanges(UserAccountService $accounts): void
    {
        $user = $this->findForUpdate((int) $this->targetId);
        $this->resetFeedback();

        $rules = [
            'name' => ['required', 'string', 'max:150'],
            'className' => ['nullable', 'string', 'max:20'],
        ];
        if (! $user->isBaaf()) {
            $rules['studyProgramId'] = ['required', 'integer', Rule::in($this->programIds())];
        }
        $this->validate($rules, $this->validationText(), $this->fieldNames());

        $data = ['name' => trim($this->name)];
        if (! $user->isBaaf()) {
            $data['study_program_id'] = $this->studyProgramId;
        }
        if ($user->account_type === AccountType::Student) {
            $data['class'] = trim($this->className) !== '' ? trim($this->className) : null;
        }

        try {
            $accounts->update($user, $data);
        } catch (ValidationException $e) {
            $this->addError('studyProgramId', (string) collect($e->errors())->flatten()->first());

            return;
        }

        $this->notice = "Akun {$user->name} diperbarui.";
        $this->resetForm();
    }

    public function resetPassword(UserAccountService $accounts): void
    {
        $user = $this->findForUpdate((int) $this->targetId);
        Gate::authorize('resetPassword', $user);
        $this->resetFeedback();

        $this->validate([
            'identityVerified' => ['accepted'],
            'identityType' => ['required', Rule::in(array_keys(self::IDENTITY_TYPES))],
        ], [
            'identityVerified.accepted' => 'Verifikasi identitas wajib dilakukan.',
            'identityType.required' => 'Pilih jenis identitas yang diperiksa (KTM, KTP, atau kartu pegawai).',
        ]);

        $plain = $accounts->resetPassword($user, $this->actor(), $this->identityType);

        $this->secret = $plain;
        $this->secretFor = $user->username;
        $this->notice = "Kata sandi {$user->name} direset. Pengguna wajib menggantinya saat login.";
        $this->resetForm();
    }

    public function toggleStatus(UserAccountService $accounts): void
    {
        $user = $this->findForUpdate((int) $this->targetId);
        $this->resetFeedback();
        $activate = ! $user->is_active;

        try {
            $accounts->setActive($user, $activate, $this->actor());
        } catch (RuleViolationException $e) {
            $this->problem = $e->reasons[0]->message ?? $e->getMessage();
            $this->resetForm();

            return;
        } catch (ValidationException $e) {
            $this->problem = (string) collect($e->errors())->flatten()->first();
            $this->resetForm();

            return;
        }

        $this->notice = "Akun {$user->name} ".($activate ? 'diaktifkan.' : 'dinonaktifkan.');
        $this->resetForm();
    }

    public function render(): View
    {
        $programs = collect(app(PeriodReader::class)->studyPrograms(false))->keyBy('id');
        $search = trim($this->search);

        $users = User::query()
            ->where('account_type', '<>', AccountType::Service->value)
            ->when($this->role !== '' && in_array($this->role, AccountType::assignableRoleNames(), true),
                fn ($q) => $q->where('account_type', AccountType::fromRoleName($this->role)->value))
            ->when($this->programId !== '', fn ($q) => $q->where('study_program_id', (int) $this->programId))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('username', 'ilike', "%$search%")
                ->orWhere('name', 'ilike', "%$search%")))
            ->orderBy('name')
            ->paginate(20);

        $target = $this->targetId !== null ? User::query()->find($this->targetId) : null;

        return view('modul1-user-management::livewire.accounts', [
            'users' => $users,
            'programs' => $programs,
            'roles' => collect(AccountType::assignableRoleNames())
                ->mapWithKeys(fn (string $r) => [$r => AccountType::fromRoleName($r)->label()]),
            'target' => $target,
            'actorId' => Auth::id(),
            'identityTypes' => self::IDENTITY_TYPES,
        ]);
    }

    /** @return list<int> */
    private function programIds(): array
    {
        return array_map(fn ($p) => $p->id, app(PeriodReader::class)->studyPrograms(false));
    }

    private function findForUpdate(int $id): User
    {
        $user = User::query()->findOrFail($id);
        Gate::authorize('update', $user);

        return $user;
    }

    private function actor(): User
    {
        /** @var User $actor */
        $actor = Auth::user();

        return $actor;
    }

    private function resetForm(): void
    {
        $this->reset(['modal', 'targetId', 'name', 'username', 'roleName', 'studyProgramId', 'className', 'identityType', 'identityVerified']);
        $this->resetValidation();
    }

    private function resetFeedback(): void
    {
        $this->notice = null;
        $this->problem = null;
        $this->dismissSecret();
    }

    /** @return array<string, string> */
    private function validationText(): array
    {
        return [
            'username.regex' => 'Username 3–30 karakter: huruf kecil, angka, titik, garis bawah, atau tanda hubung.',
            'username.unique' => 'Username sudah terdaftar.',
            'studyProgramId.required' => 'Prodi wajib diisi untuk akun Mahasiswa, Dosen, dan Koordinator TA.',
            'studyProgramId.in' => 'Prodi tidak ditemukan.',
        ];
    }

    /** @return array<string, string> */
    private function fieldNames(): array
    {
        return [
            'name' => 'nama',
            'username' => 'nama pengguna',
            'roleName' => 'peran',
            'studyProgramId' => 'prodi',
            'className' => 'kelas',
        ];
    }
}
