<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\UserManagement\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Contracts\Auth\SessionTerminator;
use App\Modules\Modul1\Features\UserManagement\Data\CreatedAccount;
use App\Modules\Modul1\Features\UserManagement\Models\CoordinatorAccountHolder;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Kelola Akun oleh BAAF (FR-M00-03, T4-31): tambah, ubah, nonaktifkan, peran global,
 * pemegang akun Koordinator, dan reset kata sandi dengan verifikasi identitas.
 * Dipanggil controller API dan komponen Livewire yang sama (R7).
 */
final class UserAccountService
{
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
        $type = AccountType::fromRoleName($data['role']);
        $programId = $type === AccountType::Baaf ? null : ($data['study_program_id'] ?? null);

        if ($type === AccountType::Coordinator) {
            $this->assertNoOtherActiveCoordinator((int) $programId);
        }

        $plain = $this->passwords->generate();

        $user = DB::transaction(function () use ($data, $type, $programId, $plain): User {
            $user = User::query()->create([
                'name' => $data['name'],
                'username' => $data['username'],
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

    /** @param array{name?:string, class?:string|null, study_program_id?:int|null} $data */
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
     * ERD v1.8.1 [D1]: account_type tetap sejak akun dibuat; satu akun = satu peran global.
     * Endpoint PUT /admin/users/{user}/role tetap ada (Route API v3 §4.2) untuk menyamakan
     * peran spatie dengan account_type, tetapi tidak dapat memindahkan akun ke peran lain.
     */
    public function changeRole(User $user, string $role): User
    {
        $target = AccountType::fromRoleName($role);

        if ($target === AccountType::Coordinator && ! $user->isCoordinator()) {
            throw ValidationException::withMessages([
                'role' => 'Satu akun Koordinator aktif per prodi; buat akun terpisah.',
            ]);
        }
        if ($target !== $user->account_type) {
            throw ValidationException::withMessages([
                'role' => 'Peran akun tidak dapat diubah setelah akun dibuat. Nonaktifkan akun ini lalu buat akun baru dengan peran yang benar.',
            ]);
        }

        $user->syncRoles([$target->roleName()]); // memperbaiki peran spatie yang tidak sinkron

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
