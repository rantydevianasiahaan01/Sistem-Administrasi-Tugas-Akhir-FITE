<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\UserManagement\Livewire;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\UserManagement\Data\AccountRole;
use App\Modules\Modul1\Features\UserManagement\Models\UserImport;
use App\Modules\Modul1\Features\UserManagement\Services\UserAccountService;
use App\Modules\Modul1\Features\UserManagement\Services\UserImportService;
use App\Shared\Spreadsheet\SpreadsheetWriter;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\GoneHttpException;

/**
 * Akun Pengguna (BAAF, FR-M00-03; Figma B02 + modal B02_02).
 * Tab Daftar akun: buat, ubah (termasuk peran), nonaktifkan, hapus (akun tanpa riwayat), reset kata sandi.
 * Akun BAAF sendiri hanya bisa direset.
 * Tab Impor Akun: unggah .xlsx/.csv → draf pratinjau → konfirmasi; riwayat impor beserta akun yang dibuat.
 */
final class Accounts extends Component
{
    use WithFileUploads;
    use WithPagination;

    #[Url]
    public string $tab = 'daftar';

    // Filter daftar
    #[Url(as: 'cari')]
    public string $search = '';

    #[Url(as: 'peran')]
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

    // Impor
    public $importFile = null;

    public ?int $importId = null;

    public ?int $historyOpen = null;

    /** @var array{title: string, name: string, username: string, password: string}|null tampil sekali */
    public ?array $credential = null;

    /**
     * Kata sandi awal tiap akun hasil impor, tampil sekali setelah konfirmasi. Tidak ikut ditutup closePanels:
     * hanya hilang lewat tombol "Sudah dicatat", karena tidak dapat ditampilkan ulang.
     *
     * @var list<array{username: string, name: string, password: string, role: string, program: string, class: string}>|null
     */
    public ?array $importCredentials = null;

    public bool $importCredentialsDownloaded = false;

    public ?string $notice = null;

    public ?string $problem = null;

    public function mount(): void
    {
        Gate::authorize('viewAny', User::class);
        // Draf impor terakhir yang belum dikonfirmasi langsung ditampilkan lagi.
        $this->importId = UserImport::query()->where('imported_by', $this->actor()->id)->where('status', 'draft')->latest('id')->value('id');
    }

    public function updating(string $field): void
    {
        if (in_array($field, ['search', 'role', 'program', 'status', 'tab'], true)) {
            $this->notice = $this->problem = null;
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'role', 'program', 'status']);
        $this->resetPage();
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
        $this->formRole = AccountRole::of($user);
        $this->formProgram = (string) ($user->study_program_id ?? '');
        $this->formClass = (string) ($user->class ?? '');
        $this->showForm = true;
    }

    public function save(UserAccountService $accounts): void
    {
        $this->notice = $this->problem = null;
        $this->username = trim($this->username); // NIM mahasiswa dikapitalkan di UserAccountService (11s24028 → 11S24028); NIP disimpan seperti diketik
        $needsProgram = AccountRole::type($this->formRole) !== AccountType::Baaf;

        if ($this->editingId === null) {
            Gate::authorize('create', User::class);
            $this->validate([
                'name' => ['required', 'string', 'max:150'],
                'username' => ['required', 'string', 'regex:/^[A-Za-z0-9._-]{3,30}$/', function ($attr, $value, $fail) use ($accounts) {
                    // NIM/NIP sudah terdaftar (termasuk beda huruf besar/kecil atau nol di depan) → tolak, jangan gandakan.
                    if (($taken = $accounts->registeredUsernames([(string) $value])) !== []) {
                        $fail('NIM/NIP sudah terdaftar sebagai akun '.reset($taken).'.');
                    }
                }],
                'formRole' => ['required', Rule::in(AccountRole::SELECTABLE)],
                'formProgram' => [Rule::requiredIf($needsProgram), 'nullable', 'integer', Rule::exists('study_programs', 'id')],
                'formClass' => ['nullable', 'string', 'max:20'],
            ], $this->messages(), $this->attributesLabels());

            try {
                $created = $accounts->create([
                    'name' => $this->name,
                    'username' => $this->username,
                    'role' => $this->formRole,
                    'study_program_id' => $needsProgram ? (int) $this->formProgram : null,
                    'class' => $this->formClass ?: null,
                ], $this->actor());
            } catch (ValidationException $e) {
                $this->addError('username', collect($e->errors())->flatten()->first());

                return;
            } catch (RuleViolationException $e) {
                $detail = $e->reasons[0]->message ?? $e->getMessage();
                $this->problem = $detail.' (HTTP 409)';

                return;
            }
            $this->credential = ['title' => 'Akun dibuat', 'name' => $created->user->name, 'username' => $created->user->username, 'password' => $created->plainPassword];
            $this->notice = "Akun {$created->user->name} dibuat sebagai ".AccountRole::label($created->user).'.';
        } else {
            $user = $this->target($this->editingId);
            $this->validate([
                'name' => ['required', 'string', 'max:150'],
                // Akun BAAF lain hanya dapat diubah namanya; peran lain dipilih dari Mahasiswa/Dosen/Koordinator TA.
                'formRole' => ['required', Rule::in($user->isBaaf() ? ['baaf'] : AccountRole::SELECTABLE)],
                'formProgram' => [Rule::requiredIf($needsProgram), 'nullable', 'integer', Rule::exists('study_programs', 'id')],
                'formClass' => ['nullable', 'string', 'max:20'],
            ], $this->messages(), $this->attributesLabels());
            try {
                if ($this->formRole !== AccountRole::of($user)) {
                    $user = $accounts->changeRole($user, $this->formRole, $this->actor(), $needsProgram ? (int) $this->formProgram : null);
                }
                $accounts->update($user, array_filter([
                    'name' => $this->name,
                    'study_program_id' => $needsProgram ? (int) $this->formProgram : null,
                    'class' => $this->formClass ?: null,
                ], fn ($v, $k) => $k !== 'study_program_id' || $v !== null, ARRAY_FILTER_USE_BOTH));
            } catch (ValidationException $e) {
                $this->addError('formRole', collect($e->errors())->flatten()->first());

                return;
            } catch (RuleViolationException $e) {
                $detail = $e->reasons[0]->message ?? $e->getMessage();
                $this->problem = $detail.' (HTTP 409)';

                return;
            }
            $this->notice = "Akun {$user->name} diperbarui (".AccountRole::label($user->refresh()).').';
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

    /** Hapus permanen; hanya berhasil untuk akun yang belum punya riwayat data TA. */
    public function deleteAccount(int $id, UserAccountService $accounts): void
    {
        $user = User::query()->findOrFail($id);
        Gate::authorize('delete', $user);
        $this->notice = $this->problem = null;
        try {
            $accounts->delete($user, $this->actor());
            $this->notice = "Akun {$user->name} ({$user->username}) dihapus permanen.";
            $this->closePanels();
            if ($this->getPage() > 1 && $this->getPage() > (int) ceil($this->filteredCount() / 15)) {
                $this->previousPage(); // baris terakhir di halaman ini terhapus
            }
        } catch (RuleViolationException $e) {
            $this->problem = $e->getMessage();
        } catch (ValidationException $e) {
            $this->problem = collect($e->errors())->flatten()->first();
        }
    }

    public function startReset(int $id): void
    {
        $user = User::query()->findOrFail($id);
        Gate::authorize('resetPassword', $user);
        $this->closePanels();
        $this->resetId = $id;
    }

    public function confirmReset(UserAccountService $accounts): void
    {
        $user = User::query()->findOrFail((int) $this->resetId);
        Gate::authorize('resetPassword', $user);
        $this->validate([
            'identityVerified' => ['accepted'],
            'identityType' => ['required', 'in:KTM,KTP,kartu_pegawai'],
        ], [
            'identityVerified.accepted' => 'Centang konfirmasi bahwa identitas sudah diperiksa tatap muka.',
            'identityType.required' => 'Centang konfirmasi bahwa identitas sudah diperiksa tatap muka.', // DEF-M00-007: pesan AC2
            'identityType.in' => 'Centang konfirmasi bahwa identitas sudah diperiksa tatap muka.',
        ], ['identityType' => 'jenis identitas']);

        $plain = $accounts->resetPassword($user, $this->actor(), $this->identityType);
        $this->credential = ['title' => 'Kata sandi direset', 'name' => $user->name, 'username' => $user->username, 'password' => $plain];
        $this->notice = "Kata sandi {$user->name} direset dan semua sesi loginnya diakhiri.";
        $this->closePanels(keepCredential: true);
    }

    /** Langkah 1 impor: baca berkas menjadi draf pratinjau (belum membuat akun). */
    public function startImport(UserImportService $imports): void
    {
        Gate::authorize('import', User::class);
        $rateKey = 'modul1:web-imports:'.$this->actor()->id;
        if (RateLimiter::tooManyAttempts($rateKey, 3)) {
            abort(429, 'Terlalu banyak percobaan impor. Maksimal 3 kali per menit.');
        }
        RateLimiter::hit($rateKey, 60);
        $this->notice = $this->problem = null;
        $this->validate([
            'importFile' => ['required', 'file', 'max:5120', 'extensions:xlsx,csv'],
        ], ['importFile.required' => 'Pilih berkas .xlsx atau .csv.', 'importFile.extensions' => 'File harus .xlsx atau .csv.']);

        try {
            $draft = $imports->draft($this->importFile, $this->actor());
        } catch (ValidationException $e) {
            $this->addError('importFile', collect($e->errors())->flatten()->first());

            return;
        } catch (\Throwable $e) {
            report($e);
            $this->addError('importFile', 'Berkas tidak dapat dibaca. Pastikan memakai template .xlsx/.csv dari halaman ini.');

            return;
        }
        $this->importId = $draft->id;
        $this->importFile = null;
        $rows = collect($draft->preview_rows ?? []);
        $ready = $rows->where('status', 'ok')->count();
        $this->notice = "Draf impor dibuat dari {$draft->total_rows} baris: {$ready} siap dibuat, "
            .$rows->where('status', 'exists')->count().' dilewati, '.$rows->where('status', 'error')->count().' perlu diperbaiki. '
            .($ready > 0 ? "Periksa draf, lalu tekan Buat {$ready} akun." : 'Perbaiki berkas Excel, lalu unggah ulang.');
    }

    /** Langkah 2 impor: buat akun dari baris yang siap. */
    public function confirmImport(UserImportService $imports): void
    {
        Gate::authorize('import', User::class);
        $this->notice = $this->problem = null;
        $import = UserImport::query()->findOrFail((int) $this->importId);
        try {
            $imports->confirm($import, $this->actor());
        } catch (RuleViolationException $e) {
            $this->problem = $e->getMessage();

            return;
        }
        $this->historyOpen = $import->id;
        $this->importCredentials = null;
        $this->importCredentialsDownloaded = false;
        if ($import->success_count > 0) {
            try {
                // Lengkapi tiap kata sandi dengan peran, prodi, dan kelas dari baris draf agar hasil siap dibagikan.
                $rows = collect($import->preview_rows ?? [])->where('status', 'ok')->keyBy('username');
                $this->importCredentials = array_map(fn (array $c) => $c + [
                    'role' => $rows[$c['username']]['role_label'] ?? '',
                    'program' => $rows[$c['username']]['program'] ?? '',
                    'class' => $rows[$c['username']]['class'] ?? '',
                ], $imports->revealCredentials($import));
            } catch (GoneHttpException) {
                // Sudah ditampilkan/diunduh di tempat lain: tidak ada yang bisa ditampilkan lagi.
            }
        }
        $this->notice = "Impor selesai: {$import->success_count} akun dibuat, {$import->failed_count} baris dilewati."
            .($this->importCredentials ? ' Unduh hasil impor (.xlsx) berisi kata sandi awal tiap akun sebelum menutupnya: hanya tersedia sekali.' : '');
    }

    /**
     * Hasil impor sebagai Excel: NIM/NIP, nama, peran, prodi, kelas, dan kata sandi awal tiap akun yang dibuat.
     * Dibuat dari daftar yang sedang tampil (tidak disimpan di server); setelah "Sudah dicatat" tidak dapat diunduh lagi.
     */
    public function downloadImportResult(SpreadsheetWriter $writer): ?StreamedResponse
    {
        Gate::authorize('import', User::class);
        if (! $this->importCredentials || $this->importCredentialsDownloaded) {
            $this->problem = 'Daftar kata sandi awal sudah diunduh dan tidak dapat ditampilkan ulang.';

            return null;
        }
        $path = $writer->write(
            ['NIM/NIP', 'Nama', 'Peran', 'Prodi', 'Kelas', 'Kata sandi awal', 'Keterangan'],
            array_map(fn (array $c) => [$c['username'], $c['name'], $c['role'] ?? '', $c['program'] ?? '', $c['class'] ?? '', $c['password'],
                'Wajib diganti saat login pertama'], $this->importCredentials),
            'Hasil Impor Akun',
        );
        $content = (string) file_get_contents($path);
        @unlink($path);
        $this->importCredentialsDownloaded = true;

        return response()->streamDownload(fn () => print ($content), 'hasil-impor-akun-'.now()->format('Ymd-His').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store',
        ]);
    }

    /** Tutup daftar kata sandi awal impor; setelah ini tidak dapat ditampilkan lagi. */
    public function dismissImportCredentials(): void
    {
        $this->importCredentials = null;
        $this->importCredentialsDownloaded = false;
    }

    public function cancelImport(UserImportService $imports): void
    {
        Gate::authorize('import', User::class);
        if ($this->importId) {
            $imports->cancel(UserImport::query()->findOrFail($this->importId));
        }
        $this->importId = null;
        $this->notice = 'Draf impor dibatalkan. Tidak ada akun yang dibuat.';
    }

    public function openDraft(int $id): void
    {
        $this->importId = $id;
        $this->tab = 'impor';
    }

    public function toggleHistory(int $id): void
    {
        $this->historyOpen = $this->historyOpen === $id ? null : $id;
    }

    public function closePanels(bool $keepCredential = false): void
    {
        $this->reset(['showForm', 'editingId', 'name', 'username', 'formRole', 'formProgram', 'formClass',
            'resetId', 'identityType', 'identityVerified', 'problem', ]);
        if (! $keepCredential) {
            $this->credential = null;
        }
        $this->resetValidation();
    }

    public function render(UserImportService $imports, UserAccountService $accounts): View
    {
        $users = $this->accountsQuery()
            // Akun terbaru di urutan teratas (9 Des 2026): akun yang baru dibuat/diimpor langsung terlihat.
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(15);

        // Penugasan nyata dosen di kelompok TA: jumlah kelompok yang sedang dibimbing / diuji, satu query.
        $assignments = [];
        foreach (DB::table('group_lecturers')->whereIn('lecturer_id', $users->getCollection()->pluck('id'))->where('is_active', true)
            ->selectRaw("lecturer_id, case when role in ('supervisor_1','supervisor_2') then 'pembimbing' else 'penguji' end as kind, count(distinct ta_group_id) as n")
            ->groupByRaw('1, 2')->get() as $a) {
            $assignments[(int) $a->lecturer_id][$a->kind] = (int) $a->n;
        }

        $programs = DB::table('study_programs')->orderBy('code')->get(['id', 'code', 'name']);
        $editing = $this->editingId ? User::query()->find($this->editingId) : null;

        return view('modul1-user-management::livewire.accounts', [
            'users' => $users,
            'assignments' => $assignments,
            'programs' => $programs,
            'programCodes' => $programs->pluck('code', 'id'),
            'import' => $this->importId ? UserImport::query()->find($this->importId) : null,
            'history' => $this->tab === 'impor' ? $imports->history() : collect(),
            'roles' => array_map(fn ($k) => AccountRole::OPTIONS[$k]['label'], array_combine(AccountRole::SELECTABLE, AccountRole::SELECTABLE)),
            'filterRoles' => array_map(fn ($o) => $o['label'], AccountRole::OPTIONS),
            'editingBaaf' => (bool) $editing?->isBaaf(),
            'roleLock' => $roleLock = $editing ? $accounts->roleLockReason($editing) : null,
            'lockedType' => $roleLock !== null ? $editing->account_type : null, // jenis akun terkunci: hanya kemampuan dosen yang boleh diubah
            'me' => $this->actor(),
        ]);
    }

    /** @return Builder<User> daftar akun sesuai filter (tanpa urutan) */
    private function accountsQuery(): Builder
    {
        return User::query()
            ->where('account_type', '<>', AccountType::Service->value)
            ->when($this->search !== '', fn ($q) => $q->where(fn ($w) => $w->where('username', 'ilike', "%{$this->search}%")->orWhere('name', 'ilike', "%{$this->search}%")))
            ->when(isset(AccountRole::OPTIONS[$this->role]), fn ($q) => $q->where('account_type', AccountRole::type($this->role)->value))
            ->when($this->program !== '', fn ($q) => $q->where('study_program_id', (int) $this->program))
            ->when($this->status !== '', fn ($q) => $q->where('is_active', $this->status === 'aktif'));
    }

    private function filteredCount(): int
    {
        return $this->accountsQuery()->count();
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
            'username.regex' => 'NIM/NIP 3–30 karakter: huruf, angka, titik, garis bawah, atau tanda hubung.',
            'formProgram.required' => 'Pilih prodi untuk peran ini.',
        ];
    }

    /** @return array<string, string> */
    private function attributesLabels(): array
    {
        // Sama dengan label kolom di form: NIM (mahasiswa), NIP (dosen), nama pengguna (Koordinator TA / BAAF).
        $username = ['mahasiswa' => 'NIM', 'dosen' => 'NIP'][$this->formRole] ?? 'nama pengguna';

        return ['name' => 'nama', 'username' => $username, 'formRole' => 'peran', 'formProgram' => 'prodi', 'formClass' => 'kelas'];
    }
}
