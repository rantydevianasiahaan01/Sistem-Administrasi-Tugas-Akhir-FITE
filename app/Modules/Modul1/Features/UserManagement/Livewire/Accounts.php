<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\UserManagement\Livewire;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\UserManagement\Models\CoordinatorAccountHolder;
use App\Modules\Modul1\Features\UserManagement\Models\UserImport;
use App\Modules\Modul1\Features\UserManagement\Services\UserAccountService;
use App\Modules\Modul1\Features\UserManagement\Services\UserImportService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/**
 * Kelola Akun BAAF (Figma B02; FR-M00-02 akun, FR-M00-03 reset kata sandi, impor Excel, pemegang
 * akun Koordinator). Memakai UserAccountService/UserImportService yang sama dengan API /admin/users.
 * Kata sandi awal/reset hanya tampil sekali di layar ($credential) dan diserahkan langsung oleh BAAF.
 */
final class Accounts extends Component
{
    use WithFileUploads;
    use WithPagination;

    public string $tab = 'daftar';

    // Filter daftar
    public string $search = '';

    public string $role = '';

    public string $program = '';

    public string $status = '';

    // Form akun
    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $username = '';

    public string $formRole = 'mahasiswa';

    public string $formProgram = '';

    public string $formClass = '';

    // Reset kata sandi
    public ?int $resetId = null;

    public string $identityType = 'KTM';

    public bool $identityVerified = false;

    // Pemegang akun Koordinator
    public ?int $holderAccountId = null;

    public string $holderLecturerId = '';

    public string $holderStartedAt = '';

    // Impor
    public $importFile = null;

    public ?int $importId = null;

    /** @var array{title: string, username: string, password: string}|null tampil sekali */
    public ?array $credential = null;

    public ?string $notice = null;

    public ?string $problem = null;

    public function mount(): void
    {
        Gate::authorize('viewAny', User::class);
    }

    public function updating(string $field): void
    {
        if (in_array($field, ['search', 'role', 'program', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function create(): void
    {
        Gate::authorize('create', User::class);
        $this->closePanels();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $user = $this->target($id);
        $this->closePanels();
        $this->editingId = $user->id;
        $this->name = $user->name;
        $this->username = $user->username;
        $this->formRole = (string) $user->account_type->roleName();
        $this->formProgram = (string) ($user->study_program_id ?? '');
        $this->formClass = (string) ($user->class ?? '');
        $this->showForm = true;
    }

    public function save(UserAccountService $accounts): void
    {
        $this->notice = $this->problem = null;
        $this->username = mb_strtolower(trim($this->username));

        if ($this->editingId === null) {
            Gate::authorize('create', User::class);
            $this->validate([
                'name' => ['required', 'string', 'max:150'],
                'username' => ['required', 'string', 'regex:/^[a-z0-9._-]{3,30}$/', Rule::unique('users', 'username')],
                'formRole' => ['required', Rule::in(AccountType::assignableRoleNames())],
                'formProgram' => [Rule::requiredIf($this->formRole !== 'baaf'), 'nullable', 'integer', Rule::exists('study_programs', 'id')],
                'formClass' => ['nullable', 'string', 'max:20'],
            ], $this->messages(), $this->attributesLabels());

            try {
                $created = $accounts->create([
                    'name' => $this->name,
                    'username' => $this->username,
                    'role' => $this->formRole,
                    'study_program_id' => $this->formRole === 'baaf' ? null : (int) $this->formProgram,
                    'class' => $this->formClass ?: null,
                ], $this->actor());
            } catch (RuleViolationException $e) {
                $this->problem = $e->getMessage();

                return;
            }
            $this->credential = ['title' => 'Akun dibuat', 'username' => $created->user->username, 'password' => $created->plainPassword];
            $this->notice = "Akun {$created->user->name} dibuat. Serahkan kata sandi awal secara langsung; pengguna wajib menggantinya saat login pertama.";
        } else {
            $user = $this->target($this->editingId);
            $this->validate([
                'name' => ['required', 'string', 'max:150'],
                'formProgram' => [Rule::requiredIf(! $user->isBaaf()), 'nullable', 'integer', Rule::exists('study_programs', 'id')],
                'formClass' => ['nullable', 'string', 'max:20'],
            ], $this->messages(), $this->attributesLabels());
            $accounts->update($user, array_filter([
                'name' => $this->name,
                'study_program_id' => $user->isBaaf() ? null : (int) $this->formProgram,
                'class' => $this->formClass ?: null,
            ], fn ($v, $k) => $k !== 'study_program_id' || $v !== null, ARRAY_FILTER_USE_BOTH));
            $this->notice = "Akun {$user->name} diperbarui.";
        }
        $this->closePanels(keepCredential: true);
    }

    public function toggleActive(int $id, UserAccountService $accounts): void
    {
        $user = $this->target($id);
        $this->notice = $this->problem = null;
        try {
            $accounts->setActive($user, ! $user->is_active, $this->actor());
            $this->notice = $user->is_active ? "Akun {$user->name} diaktifkan." : "Akun {$user->name} dinonaktifkan dan semua sesinya diakhiri.";
        } catch (RuleViolationException $e) {
            $this->problem = $e->getMessage();
        } catch (ValidationException $e) {
            $this->problem = collect($e->errors())->flatten()->first();
        }
    }

    public function startReset(int $id): void
    {
        $this->target($id);
        $this->closePanels();
        $this->resetId = $id;
    }

    public function confirmReset(UserAccountService $accounts): void
    {
        $user = $this->target((int) $this->resetId);
        Gate::authorize('resetPassword', $user);
        $this->validate([
            'identityVerified' => ['accepted'],
            'identityType' => ['required', 'in:KTM,KTP,kartu_pegawai'],
        ], ['identityVerified.accepted' => 'Centang konfirmasi bahwa identitas sudah diperiksa tatap muka.']);

        $plain = $accounts->resetPassword($user, $this->actor(), $this->identityType);
        $this->credential = ['title' => 'Kata sandi direset', 'username' => $user->username, 'password' => $plain];
        $this->notice = "Kata sandi {$user->name} direset. Semua sesinya diakhiri; pengguna wajib menggantinya saat login.";
        $this->closePanels(keepCredential: true);
    }

    public function startHolder(int $accountId): void
    {
        $account = $this->target($accountId);
        abort_unless($account->isCoordinator(), 422);
        $this->closePanels();
        $this->holderAccountId = $accountId;
        $this->holderStartedAt = CarbonImmutable::today('Asia/Jakarta')->toDateString();
    }

    public function saveHolder(UserAccountService $accounts): void
    {
        $account = $this->target((int) $this->holderAccountId);
        $this->validate([
            'holderLecturerId' => ['required', 'integer', Rule::exists('users', 'id')->where('account_type', AccountType::Lecturer->value)],
            'holderStartedAt' => ['required', 'date_format:Y-m-d'],
        ], ['holderLecturerId.required' => 'Pilih dosen pemegang akun.']);

        try {
            $accounts->assignCoordinatorHolder($account, (int) $this->holderLecturerId, CarbonImmutable::parse($this->holderStartedAt), $this->actor());
            $this->notice = "Pemegang akun {$account->username} diperbarui.";
            $this->closePanels();
        } catch (RuleViolationException $e) {
            $this->problem = $e->getMessage();
        }
    }

    public function startImport(UserImportService $imports): void
    {
        Gate::authorize('import', User::class);
        $this->validate([
            'importFile' => ['required', 'file', 'max:5120', 'extensions:xlsx,csv'],
        ], ['importFile.required' => 'Pilih berkas .xlsx atau .csv.', 'importFile.extensions' => 'File harus .xlsx atau .csv.']);

        $import = $imports->start($this->importFile, $this->actor());
        $this->importId = $import->id;
        $this->importFile = null;
        $this->notice = 'Impor dimulai. Status di bawah diperbarui otomatis.';
    }

    public function closePanels(bool $keepCredential = false): void
    {
        $this->reset(['showForm', 'editingId', 'name', 'username', 'formRole', 'formProgram', 'formClass',
            'resetId', 'identityType', 'identityVerified', 'holderAccountId', 'holderLecturerId', 'holderStartedAt']);
        if (! $keepCredential) {
            $this->credential = null;
        }
        $this->resetValidation();
    }

    public function render(): View
    {
        $users = User::query()
            ->where('account_type', '<>', AccountType::Service->value)
            ->when($this->search !== '', fn ($q) => $q->where(fn ($w) => $w->where('username', 'ilike', "%{$this->search}%")->orWhere('name', 'ilike', "%{$this->search}%")))
            ->when($this->role !== '', fn ($q) => $q->where('account_type', AccountType::fromRoleName($this->role)->value))
            ->when($this->program !== '', fn ($q) => $q->where('study_program_id', (int) $this->program))
            ->when($this->status !== '', fn ($q) => $q->where('is_active', $this->status === 'aktif'))
            ->orderBy('account_type')->orderBy('name')
            ->paginate(15);

        $programs = DB::table('study_programs')->orderBy('code')->get(['id', 'code', 'name']);
        $coordinators = User::query()->where('account_type', AccountType::Coordinator->value)->orderBy('username')->get();
        $holders = CoordinatorAccountHolder::query()->whereIn('coordinator_user_id', $coordinators->pluck('id'))->whereNull('ended_at')
            ->get()->keyBy('coordinator_user_id');
        $lecturers = User::query()->where('account_type', AccountType::Lecturer->value)->where('is_active', true)->orderBy('name')->get(['id', 'name', 'study_program_id']);

        return view('modul1-user-management::livewire.accounts', [
            'users' => $users,
            'programs' => $programs,
            'programCodes' => $programs->pluck('code', 'id'),
            'coordinators' => $coordinators,
            'holders' => $holders,
            'lecturers' => $lecturers,
            'lecturerNames' => $lecturers->pluck('name', 'id'),
            'import' => $this->importId ? UserImport::query()->find($this->importId) : null,
            'roles' => ['mahasiswa' => 'Mahasiswa', 'dosen' => 'Dosen', 'koordinator' => 'Koordinator TA', 'baaf' => 'BAAF'],
            'me' => $this->actor(),
        ]);
    }

    private function target(int $id): User
    {
        $user = User::query()->findOrFail($id);
        Gate::authorize('update', $user);

        return $user;
    }

    private function actor(): User
    {
        /** @var User */
        return Auth::user();
    }

    /** @return array<string, string> */
    protected function messages(): array
    {
        return [
            'username.regex' => 'Username 3–30 karakter: huruf kecil, angka, titik, garis bawah, atau tanda hubung.',
            'username.unique' => 'Username sudah terdaftar.',
            'formProgram.required' => 'Prodi wajib diisi untuk akun Mahasiswa, Dosen, dan Koordinator TA.',
        ];
    }

    /** @return array<string, string> */
    private function attributesLabels(): array
    {
        return ['name' => 'nama', 'formRole' => 'peran', 'formProgram' => 'prodi', 'formClass' => 'kelas'];
    }
}
