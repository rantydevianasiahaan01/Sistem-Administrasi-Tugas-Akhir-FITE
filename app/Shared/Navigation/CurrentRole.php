<?php

declare(strict_types=1);

namespace App\Shared\Navigation;

use App\Models\AccountType;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Menentukan jenis akun pengguna untuk keperluan tampilan (menu sidebar).
 *
 * Ini BUKAN pengganti otorisasi. Hak akses tetap dicek oleh RBAC/Policy
 * (middleware role:*, Gate). Kelas ini hanya memilih menu yang ditampilkan.
 *
 * Dipindahkan dari App\Modul1\Support\CurrentRole (branch feat/layout-modul1, S-9.2)
 * dan disesuaikan dengan users.account_type (enum AccountType, ERD v1.8.1).
 */
final class CurrentRole
{
    public static function for(?Authenticatable $user): string
    {
        $roles = array_keys(config('modul1.roles', []));
        $default = (string) config('modul1.default_role', 'mahasiswa');

        if (! $user) {
            return $default;
        }

        // 1) Pratinjau lokal: ?sebagai=koordinator (hanya APP_ENV=local, untuk review desain).
        if (app()->environment('local')) {
            $preview = strtolower((string) request()->query('sebagai', session('modul1_sebagai', '')));
            if (in_array($preview, $roles, true)) {
                session(['modul1_sebagai' => $preview]);

                return $preview;
            }
        }

        // 2) Kolom users.account_type → nama peran (student → mahasiswa, dst.).
        $type = $user->account_type ?? null;
        if (is_string($type)) {
            $type = AccountType::tryFrom($type);
        }
        $role = $type instanceof AccountType ? $type->roleName() : null;

        return in_array($role, $roles, true) ? $role : $default;
    }

    /** Baris identitas di header (NIM untuk mahasiswa, selain itu nama peran). */
    public static function identitas(?Authenticatable $user): string
    {
        $role = self::for($user);
        $demo = app()->environment('local')
            ? (config('modul1.demo_accounts', [])[(string) ($user->username ?? '')] ?? null)
            : null;

        if ($demo) {
            return $demo['identitas'];
        }

        // Username mahasiswa = NIM (BR-15).
        if ($role === 'mahasiswa' && filled($user->username ?? null)) {
            return 'NIM '.$user->username;
        }

        // Figma B01–B21: akun BAAF bersubjudul nama unit.
        if ($role === 'baaf') {
            return 'Biro Administrasi Akademik FITE';
        }

        return (string) config("modul1.roles.$role", '');
    }
}
