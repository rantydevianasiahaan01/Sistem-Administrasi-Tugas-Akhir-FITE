<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\UserManagement\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Contracts\Auth\SessionTerminator;
use App\Modules\Modul1\Features\UserManagement\Data\AccountRole;
use App\Modules\Modul1\Features\UserManagement\Data\CreatedAccount;
use App\Modules\Modul1\Features\UserManagement\Models\CoordinatorAccountHolder;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Kelola Akun oleh BAAF (FR-M00-03, T4-31): tambah, ubah, nonaktifkan, hapus akun tanpa riwayat, peran global,
 * pemegang akun Koordinator, dan reset kata sandi dengan verifikasi identitas.
 * Dipanggil controller API dan komponen Livewire yang sama (R7).
 */
final class UserAccountService
{
    /** SQLSTATE PostgreSQL untuk pelanggaran foreign key. */
    private const FOREIGN_KEY_VIOLATION = '23503';

    public function __construct(
        private readonly PasswordGenerator $passwords,
        private readonly SessionTerminator $sessions,
    ) {}

    /**
     * @param  array{name:string, username:string, role:string, study_program_id?:int|null, class?:string|null}  $data
     *
     * @throws RuleViolationException prodi sudah punya akun Koordinator aktif (AC9 → 409)
     */
    public function create(array $data, User $actor): CreatedAccount
    {
        $role = $data['role'];
        $type = AccountRole::type($role);
        $programId = $type === AccountType::Baaf ? null : ($data['study_program_id'] ?? null);
        // NIM mahasiswa selalu berhuruf kapital (mis. 11s24028 → 11S24028); NIP/username lain disimpan persis seperti
        // diketik. Duplikat tetap dicek tanpa membedakan huruf besar/kecil (revisi 9 Des 2026).
        $username = trim($data['username']);
        if ($type === AccountType::Student) {
            $username = mb_strtoupper($username);
        }

        if (($taken = $this->registeredUsernames([$username])) !== []) {
            throw ValidationException::withMessages(['username' => "NIM/NIP {$username} sudah terdaftar sebagai akun {$taken[$username]}."]);
        }
        if ($type === AccountType::Coordinator) {
            $this->assertNoOtherActiveCoordinator((int) $programId);
        }

        $plain = $this->passwords->generate();

        $user = DB::transaction(function () use ($data, $type, $programId, $plain, $username): User {
            $user = User::query()->create([
                'name' => $data['name'],
                'username' => $username,
                'account_type' => $type,
                'password' => $plain,
                'study_program_id' => $programId,
                'class' => $type === AccountType::Student ? ($data['class'] ?? null) : null,
                'is_active' => true,
                'must_change_password' => true,
            ]);
            $user->assignRole($type->roleName());

            return $user;
        });

        return new CreatedAccount($user->refresh(), $plain);
    }

    /**
     * NIM/NIP yang sudah terdaftar (masukan 9): pembanding tanpa beda huruf besar/kecil dan, untuk NIM/NIP angka,
     * tanpa beda nol di depan (Excel sering membuang "0" pada NIP). Hasil: username yang dicari → username terdaftar.
     *
     * @param  list<string>  $usernames
     * @return array<string, string>
     */
    public function registeredUsernames(array $usernames): array
    {
        $norm = fn (string $u) => ctype_digit($u) ? (ltrim($u, '0') ?: '0') : mb_strtolower($u);
        $wanted = [];
        foreach ($usernames as $u) {
            $u = trim($u); // kunci hasil = username persis seperti dicari; pencocokan tetap tanpa beda huruf
            if ($u !== '') {
                $wanted[$norm($u)][] = $u;
            }
        }
        if ($wanted === []) {
            return [];
        }
        $keys = array_map('strval', array_keys($wanted));
        $found = [];
        User::query()
            ->where(fn ($q) => $q->whereIn(DB::raw('lower(username)'), $keys)
                ->orWhere(fn ($w) => $w->whereRaw("username ~ '^[0-9]+$'")
                    ->whereIn(DB::raw("coalesce(nullif(ltrim(username, '0'), ''), '0')"), $keys)))
            ->pluck('username')
            ->each(function (string $existing) use ($norm, $wanted, &$found) {
                foreach ($wanted[$norm(mb_strtolower($existing))] ?? [] as $u) {
                    $found[$u] = $existing;
                }
            });

        return $found;
    }

    /**
     * Ubah peran (masukan 10). Kemampuan dosen (pembimbing/penguji) selalu boleh diubah. Jenis akun hanya boleh
     * berganti bila akun belum punya data TA pada peran lamanya, agar riwayat kelompok/penilaian tidak rusak.
     */
    public function changeRole(User $user, string $role, ?User $actor = null, ?int $studyProgramId = null): User
    {
        if (! array_key_exists($role, AccountRole::OPTIONS)) {
            throw ValidationException::withMessages(['role' => 'Peran tidak dikenal.']);
        }
        if ($actor !== null && $actor->id === $user->id) {
            throw ValidationException::withMessages(['role' => 'Anda tidak dapat mengubah peran akun Anda sendiri.']);
        }
        $target = AccountRole::type($role);

        if ($target !== $user->account_type) {
            if (($reason = $this->roleLockReason($user)) !== null) {
                throw ValidationException::withMessages(['role' => $reason]);
            }
            $programId = $target === AccountType::Baaf ? null : ($studyProgramId ?? $user->study_program_id);
            if ($target !== AccountType::Baaf && $programId === null) {
                throw ValidationException::withMessages(['study_program_id' => 'Pilih prodi untuk peran ini.']);
            }
            if ($target === AccountType::Coordinator) {
                $this->assertNoOtherActiveCoordinator((int) $programId, $user->id);
            }
            $user->forceFill([
                'account_type' => $target,
                'study_program_id' => $programId,
                'class' => $target === AccountType::Student ? $user->class : null,
            ]);
        }

        DB::transaction(function () use ($user, $target) {
            $user->save();
            $user->syncRoles([$target->roleName()]);
        });

        return $user->refresh();
    }

    /** Alasan jenis akun tidak boleh diganti (sudah punya data TA), atau null bila boleh. */
    public function roleLockReason(User $user): ?string
    {
        return match ($user->account_type) {
            AccountType::Student => DB::table('ta_registrations')->where('student_id', $user->id)->exists()
                || DB::table('group_members')->where('student_id', $user->id)->exists()
                ? 'Mahasiswa ini sudah punya pendaftaran/kelompok TA, sehingga jenis akunnya tidak dapat diganti.' : null,
            AccountType::Lecturer => DB::table('group_lecturers')->where('lecturer_id', $user->id)->exists()
                ? 'Dosen ini sudah pernah ditugaskan ke kelompok TA. Ubah kemampuan pembimbing/penguji saja, atau buat akun baru.' : null,
            AccountType::Coordinator => DB::table('ta_groups')->where('created_by', $user->id)->exists()
                ? 'Akun Koordinator ini sudah mengelola kelompok TA, sehingga jenis akunnya tidak dapat diganti.' : null,
            default => null,
        };
    }

    public function update(User $user, array $data): User
    {
        if (array_key_exists('study_program_id', $data)
            && $user->isCoordinator()
            && (int) $data['study_program_id'] !== $user->study_program_id) {
            throw ValidationException::withMessages([
                'study_program_id' => 'Prodi akun Koordinator tidak dapat dipindah. Nonaktifkan akun ini lalu buat akun Koordinator baru untuk prodi tujuan.',
            ]);
        }
        if (array_key_exists('study_program_id', $data) && $user->isBaaf()) {
            unset($data['study_program_id']); // BAAF tingkat fakultas, selalu tanpa prodi
        }
        if (array_key_exists('class', $data) && $user->account_type !== AccountType::Student) {
            unset($data['class']);
        }

        $user->fill(array_intersect_key($data, array_flip(['name', 'class', 'study_program_id'])));
        $user->save();

        return $user;
    }

    /**
     * Hapus permanen akun yang belum punya riwayat data (mis. salah buat atau salah impor).
     * Akun yang sudah dirujuk data TA (kelompok, MoM, nilai, log, dll.) ditolak oleh foreign key
     * basis data; untuk akun seperti itu BAAF menonaktifkan saja agar riwayatnya tetap utuh.
     *
     * @throws RuleViolationException akun sudah punya riwayat data (409)
     */
    public function delete(User $user, User $actor): void
    {
        if ($user->id === $actor->id) {
            throw ValidationException::withMessages(['user' => 'Anda tidak dapat menghapus akun Anda sendiri.']);
        }

        try {
            // Sesi & token login dan catatan pemegang akun Koordinator bukan riwayat TA: ikut dihapus.
            // Bila penghapusan akun gagal karena foreign key, semuanya dibatalkan bersama transaksi ini.
            DB::transaction(function () use ($user): void {
                $this->sessions->terminateAll($user->id);
                CoordinatorAccountHolder::query()->where('coordinator_user_id', $user->id)->delete();
                $user->delete();
            });
        } catch (QueryException $e) {
            if ($e->getCode() !== self::FOREIGN_KEY_VIOLATION) {
                throw $e;
            }
            throw RuleViolationException::because(
                [new Reason('account_has_history', "Akun {$user->name} sudah memiliki riwayat data TA sehingga tidak dapat dihapus. Nonaktifkan saja agar riwayatnya tetap tersimpan.")],
                "Akun {$user->name} sudah memiliki riwayat data TA sehingga tidak dapat dihapus. Nonaktifkan saja agar riwayatnya tetap tersimpan.",
            );
        }
    }

    /** @throws RuleViolationException mengaktifkan Koordinator kedua untuk prodi yang sama */
    public function setActive(User $user, bool $active, User $actor): User
    {
        if ($user->id === $actor->id && ! $active) {
            throw ValidationException::withMessages(['is_active' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
        }
        if ($active && $user->isCoordinator() && ! $user->is_active) {
            $this->assertNoOtherActiveCoordinator((int) $user->study_program_id, $user->id);
        }

        DB::transaction(function () use ($user, $active): void {
            $user->is_active = $active;
            $user->save();

            if (! $active && $user->isCoordinator()) {
                CoordinatorAccountHolder::query()
                    ->where('coordinator_user_id', $user->id)->whereNull('ended_at')
                    ->update(['ended_at' => CarbonImmutable::today(), 'updated_at' => now()]);
            }
        });

        if (! $active) {
            $this->sessions->terminateAll($user->id);
        }

        return $user;
    }

    /**
     * Reset kata sandi setelah identitas diverifikasi tatap muka (FR-M00-03 AC3–AC5, UC-M00-20).
     *
     * @param  string  $identityType  KTM | KTP | kartu_pegawai
     * @return string kata sandi sementara, hanya ditampilkan sekali
     */
    public function resetPassword(User $user, User $actor, string $identityType): string
    {
        $plain = $this->passwords->generate();

        DB::transaction(function () use ($user, $actor, $identityType, $plain): void {
            $user->forceFill([
                'password' => $plain,
                'must_change_password' => true,
                'password_reset_by' => $actor->id,
                'password_reset_at' => CarbonImmutable::now(),
                'password_reset_identity' => $identityType,
                'remember_token' => null,
            ])->save();
        });

        $this->sessions->terminateAll($user->id);

        return $plain;
    }

    /**
     * Mencatat dosen pemegang akun Koordinator (serah terima tahunan). Pemegang lama ditutup
     * di transaksi yang sama; dua pemegang aktif dicegah partial unique index (→ 409).
     */
    public function assignCoordinatorHolder(User $coordinatorAccount, int $lecturerId, CarbonImmutable $startedAt, User $actor): CoordinatorAccountHolder
    {
        if (! $coordinatorAccount->isCoordinator()) {
            throw ValidationException::withMessages(['user' => 'Pemegang hanya dicatat untuk akun Koordinator TA.']);
        }

        $lecturer = User::query()->find($lecturerId);
        if ($lecturer === null || $lecturer->account_type !== AccountType::Lecturer || ! $lecturer->is_active) {
            throw ValidationException::withMessages(['lecturer_id' => 'Pemegang harus akun Dosen yang aktif.']);
        }
        if ($lecturer->study_program_id !== $coordinatorAccount->study_program_id) {
            throw ValidationException::withMessages(['lecturer_id' => 'Dosen harus berasal dari prodi akun Koordinator ini.']);
        }

        return DB::transaction(function () use ($coordinatorAccount, $lecturerId, $startedAt, $actor): CoordinatorAccountHolder {
            $current = CoordinatorAccountHolder::query()
                ->where('coordinator_user_id', $coordinatorAccount->id)->whereNull('ended_at')
                ->lockForUpdate()->first();

            if ($current !== null) {
                if ($startedAt->lessThanOrEqualTo($current->started_at)) {
                    throw ValidationException::withMessages([
                        'started_at' => 'Tanggal mulai harus setelah tanggal mulai pemegang saat ini ('.$current->started_at->format('d-m-Y').').',
                    ]);
                }
                $current->ended_at = $startedAt->subDay();
                $current->save();
            }

            return CoordinatorAccountHolder::query()->create([
                'coordinator_user_id' => $coordinatorAccount->id,
                'lecturer_id' => $lecturerId,
                'started_at' => $startedAt,
                'assigned_by' => $actor->id,
            ]);
        });
    }

    private function assertNoOtherActiveCoordinator(int $studyProgramId, ?int $exceptUserId = null): void
    {
        $exists = User::query()
            ->where('account_type', AccountType::Coordinator->value)
            ->where('study_program_id', $studyProgramId)
            ->where('is_active', true)
            ->when($exceptUserId, fn ($q) => $q->where('id', '<>', $exceptUserId))
            ->exists();

        if ($exists) {
            throw new RuleViolationException(
                'Satu akun Koordinator aktif per prodi; buat akun terpisah.',
                [new Reason('coordinator_already_active', 'Prodi ini sudah memiliki akun Koordinator TA aktif. Nonaktifkan akun lama lebih dulu.')],
            );
        }
    }
}
