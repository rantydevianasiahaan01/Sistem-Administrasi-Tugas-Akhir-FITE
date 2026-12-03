<?php

declare(strict_types=1);

namespace Database\Seeders\Modul1;

use App\Models\AccountType;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Akun contoh untuk mencoba tampilan Beranda per peran di laptop sendiri.
 *
 *   php artisan db:seed --class="Database\Seeders\Modul1\DemoPeranSeeder"
 *
 * HANYA untuk lokal. Peran dibaca dari config modul1.demo_accounts sampai
 * RBAC selesai. Kata sandi semua akun: password
 *
 * Porting dari branch feat/layout-modul1 (S-9.2). Akan digabung ke seeder
 * demo Fase 10 (S-10.6) setelah tabel users final (migrasi 03, Q-B1).
 */
class DemoPeranSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            $this->command?->warn('DemoPeranSeeder hanya dijalankan di APP_ENV=local.');

            return;
        }

        foreach (config('modul1.demo_accounts', []) as $username => $akun) {
            $user = User::firstOrNew(['username' => (string) $username]);
            $user->name = $akun['name'];
            $user->account_type = AccountType::fromRoleName($akun['role']);
            $user->password = Hash::make('password');
            $user->is_active = true;
            $user->must_change_password = false;
            $user->save();

            $this->command?->line("  {$akun['role']}: {$username}");
        }

        $this->command?->info('Akun contoh siap. Kata sandi semua akun: password');
    }
}
