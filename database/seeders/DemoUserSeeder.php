<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AccountType;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Akun awal dan akun demo. Aman dijalankan ulang (upsert per username).
 *
 *  - Semua lingkungan: akun BAAF awal `baaf` (pembuat akun lain lewat Kelola Akun).
 *    Di luar local/testing, kata sandinya WAJIB dari env SEED_BAAF_PASSWORD dan
 *    harus diganti saat login pertama.
 *  - local/testing: satu Koordinator per prodi yang belum punya Koordinator aktif
 *    (`koordinator.<kode prodi>`), dan akun demo per aktor dari config
 *    modul1.demo_accounts (menggantikan DemoPeranSeeder dari S-9.2).
 *    Kata sandi akun lokal: password
 *
 * Jalankan setelah RoleSeeder, StudyProgramSeeder, dan (bila ada) ContractSampleSeeder,
 * karena hanya boleh ada satu Koordinator aktif per prodi.
 */
class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        $local = app()->environment(['local', 'testing']);

        $baafPassword = $local ? 'password' : (string) env('SEED_BAAF_PASSWORD', '');
        if ($baafPassword === '') {
            $this->command?->warn('SEED_BAAF_PASSWORD kosong; akun BAAF awal tidak dibuat.');
        } else {
            $this->account('baaf', 'BAAF FITE', AccountType::Baaf, null, $baafPassword, mustChange: ! $local);
        }

        if (! $local) {
            return;
        }

        foreach (DB::table('study_programs')->where('is_active', true)->orderBy('id')->get() as $program) {
            if (! $this->hasActiveCoordinator((int) $program->id)) {
                $this->account('koordinator.'.strtolower($program->code), "Koordinator TA {$program->code}",
                    AccountType::Coordinator, (int) $program->id, 'password');
            }
        }

        $firstProgram = (int) DB::table('study_programs')->orderBy('id')->value('id');
        foreach (config('modul1.demo_accounts', []) as $username => $akun) {
            $type = AccountType::fromRoleName($akun['role']);
            $programId = $type === AccountType::Baaf ? null : $firstProgram;

            $exists = User::query()->where('username', (string) $username)->exists();
            if ($type === AccountType::Coordinator && ! $exists && $this->hasActiveCoordinator($programId)) {
                $this->command?->line("  lewati {$username}: prodi {$programId} sudah punya Koordinator aktif");

                continue;
            }

            $this->account((string) $username, $akun['name'], $type, $programId, 'password');
        }

        $this->command?->info('Akun demo siap. Kata sandi akun lokal: password');
    }

    private function account(string $username, string $name, AccountType $type, ?int $programId, string $password, bool $mustChange = false): void
    {
        $user = User::query()->firstOrNew(['username' => $username]);
        $isNew = ! $user->exists;

        $user->fill([
            'name' => $name,
            'account_type' => $type,
            'study_program_id' => $programId,
            'class' => $type === AccountType::Student ? 'IF-22' : null,
            'is_active' => true,
        ]);
        if ($isNew) {
            $user->password = Hash::make($password);
            $user->must_change_password = $mustChange;
        } elseif (app()->environment(['local', 'testing'])) {
            // Lokal: akun bawaan tidak pernah dipaksa ganti kata sandi, juga akun yang dibuat sebelum APP_ENV=local.
            $user->must_change_password = false;
        }
        $user->save();

        if ($type->roleName() !== null) {
            $user->syncRoles([$type->roleName()]);
        }

        $this->command?->line(sprintf('  %s %s: %s', $isNew ? 'buat' : 'ada', $type->roleName(), $username));
    }

    private function hasActiveCoordinator(?int $programId): bool
    {
        return $programId !== null && DB::table('users')
            ->where('account_type', AccountType::Coordinator->value)
            ->where('study_program_id', $programId)
            ->where('is_active', true)
            ->exists();
    }
}
