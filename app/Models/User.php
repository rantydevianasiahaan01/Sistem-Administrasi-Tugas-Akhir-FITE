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
 * Kolom mengikuti ERD v1.8 Part 1: tabel `users` TIDAK memakai `email`
 * maupun kolom verifikasi email. Username disimpan huruf kecil.
 *
 * TODO(ERD): berkas ERD v1.8 Part 1 belum ada di repo ini. Daftar kolom di
 * bawah disusun dari Rancangan Route API v3 (`POST /admin/users`, `GET /me`).
 * Samakan dengan ERD sebelum migrasi `users` ditulis di schema/.
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    /** @var list<string> */
    protected $fillable = [
        'name',
        'username',
        'password',
        'study_program_id',
        'class',
        'is_active',
        'must_change_password',
    ];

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
        ];
    }
}
