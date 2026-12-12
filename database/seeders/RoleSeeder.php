<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AccountType;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Peran spatie (teams = false, guard web): mahasiswa, dosen, koordinator, baaf.
 * Nama diambil dari AccountType::assignableRoleNames() agar satu sumber dengan
 * middleware role:* dan Kelola Akun. Aman dijalankan ulang.
 */
class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (AccountType::assignableRoleNames() as $name) {
            Role::findOrCreate($name, 'web');
        }

        $this->command?->info('Peran: '.implode(', ', AccountType::assignableRoleNames()));
    }
}
