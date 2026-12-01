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
 * Kolom mengikuti ERD v1.8 §2 (docs/ERD.md): tabel `users` TIDAK memakai
 * `email` maupun kolom verifikasi email, dan `active_team_id` dihapus di v1.8
 * (Q1, fitur Ganti Peran dihapus). Username disimpan huruf kecil.
 *
 * Peran global diambil dari spatie (`model_has_roles`), bukan kolom di sini.
 * `account_type` adalah kolom tersendiri: dipakai FK komposit
 * `users (id, account_type, study_program_id)` dari `similarity_checks`
 * (ERD §6), jadi tabel `users` perlu UNIQUE atas ketiga kolom itu.
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    /** @var list<string> */
    protected $fillable = [
        'username',
        'name',
        'account_type',
        'password',
        'study_program_id',
        'class',
        'is_active',
        'must_change_password',
    ];

    // Sengaja di luar $fillable (diisi layanan, bukan mass assignment):
    // password_reset_by, password_reset_at, password_reset_identity.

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
            'password_reset_at' => 'datetime',
        ];
    }
}
