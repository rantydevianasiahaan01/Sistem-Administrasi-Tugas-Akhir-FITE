<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * Satu-satunya model Eloquent lintas fitur (Keputusan Struktur Repo 30 Nov).
 *
<<<<<<< HEAD
 * Kolom mengikuti ERD v1.8 Part 1: tabel `users` TIDAK memakai `email`
 * maupun kolom verifikasi email. Username disimpan huruf kecil.
 *
 * TODO(ERD): berkas ERD v1.8 Part 1 belum ada di repo ini. Daftar kolom di
 * bawah disusun dari Rancangan Route API v3 (`POST /admin/users`, `GET /me`).
 * Samakan dengan ERD sebelum migrasi `users` ditulis di schema/.
=======
 * Kolom mengikuti ERD v1.8 §2 (docs/ERD.md): tabel `users` TIDAK memakai
 * `email` maupun kolom verifikasi email, dan `active_team_id` dihapus di v1.8
 * (Q1, fitur Ganti Peran dihapus). Username disimpan huruf kecil.
 *
 * Peran global diambil dari spatie (`model_has_roles`), bukan kolom di sini.
 * `account_type` adalah kolom tersendiri: dipakai FK komposit
 * `users (id, account_type, study_program_id)` dari `similarity_checks`
 * (ERD §6), jadi tabel `users` perlu UNIQUE atas ketiga kolom itu.
>>>>>>> refs/rewritten/main
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    /** @var list<string> */
    protected $fillable = [
<<<<<<< HEAD
        'name',
        'username',
=======
        'username',
        'name',
        'account_type',
>>>>>>> refs/rewritten/main
        'password',
        'study_program_id',
        'class',
        'is_active',
        'must_change_password',
    ];

<<<<<<< HEAD
=======
    // Sengaja di luar $fillable (diisi layanan, bukan mass assignment):
    // password_reset_by, password_reset_at, password_reset_identity.

>>>>>>> refs/rewritten/main
    /** @var list<string> */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
<<<<<<< HEAD
=======
            'password_reset_at' => 'datetime',
>>>>>>> refs/rewritten/main
        ];
    }
}
