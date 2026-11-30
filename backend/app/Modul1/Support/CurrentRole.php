<?php

namespace App\Modul1\Support;

use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Menentukan jenis akun pengguna untuk keperluan tampilan (menu sidebar).
 *
 * Ini BUKAN pengganti otorisasi. Hak akses tetap dicek oleh RBAC/Policy
 * (T4-27, T4-30). Kelas ini hanya memilih menu yang ditampilkan.
 */
class CurrentRole
{
    public static function for(?Authenticatable $user): string
    {
        $roles = array_keys(config('modul1.roles', []));
        $default = config('modul1.default_role', 'mahasiswa');

        if (! $user) {
            return $default;
        }

        // 1) Kolom account_type (ERD v1.6), jika sudah ada di tabel users.
        $type = strtolower((string) ($user->account_type ?? ''));
        if (in_array($type, $roles, true)) {
            return $type;
        }

        // 2) Role spatie/laravel-permission, jika paketnya sudah terpasang (T4-27).
        if (method_exists($user, 'hasRole')) {
            $map = [
                'koordinator' => ['Koordinator', 'Koordinator TA'],
                'baaf' => ['BAAF'],
                'dosen' => ['Dosen'],
                'mahasiswa' => ['Mahasiswa'],
            ];

            foreach ($map as $key => $names) {
                foreach ($names as $name) {
                    try {
                        if ($user->hasRole($name)) {
                            return $key;
                        }
                    } catch (\Throwable) {
                        // Role belum ada di database; lanjutkan.
                    }
                }
            }
        }

        // 3) Akun contoh demo lokal (config modul1.demo_accounts).
        if (app()->environment('local')) {
            $demo = (config('modul1.demo_accounts', [])[strtolower((string) ($user->email ?? ''))] ?? null);
            if ($demo && in_array($demo['role'], $roles, true) && ! request()->has('sebagai')) {
                return $demo['role'];
            }
        }

        // 4) Pratinjau lokal: ?sebagai=koordinator (hanya saat APP_ENV=local).
        if (app()->environment('local')) {
            $preview = strtolower((string) request()->query('sebagai', session('modul1_sebagai', '')));
            if (in_array($preview, $roles, true)) {
                session(['modul1_sebagai' => $preview]);

                return $preview;
            }
        }

        return $default;
    }

    /** Baris identitas di header (NIM, NIP/NIDN, atau nama peran). */
    public static function identitas(?Authenticatable $user): string
    {
        $role = static::for($user);
        $demo = app()->environment('local')
            ? (config('modul1.demo_accounts', [])[strtolower((string) ($user->email ?? ''))] ?? null)
            : null;

        return $user->nim ?? $user->nip ?? ($demo['identitas'] ?? config("modul1.roles.$role", ''));
    }
}
