<?php

namespace Database\Seeders\Modul1;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Akun contoh untuk mencoba tampilan Beranda per peran di laptop sendiri.
 *
 *   php artisan db:seed --class="Database\Seeders\Modul1\DemoPeranSeeder"
 *
 * HANYA untuk lokal. Peran dibaca dari config modul1.demo_accounts sampai
 * RBAC (T4-27) selesai. Kata sandi semua akun: password
 */
class DemoPeranSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            $this->command?->warn('DemoPeranSeeder hanya dijalankan di APP_ENV=local.');

            return;
        }

        foreach (config('modul1.demo_accounts', []) as $email => $akun) {
            $user = User::firstOrNew(['email' => $email]);
            $user->name = $akun['name'];
            $user->password = Hash::make('password');
            $user->email_verified_at = now();
            $user->save();

            $this->command?->line("  {$akun['role']}: {$email}");
        }

        $this->command?->info('Akun contoh siap. Kata sandi semua akun: password');
    }
}
