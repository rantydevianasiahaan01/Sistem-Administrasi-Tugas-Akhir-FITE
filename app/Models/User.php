<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * Satu-satunya model Eloquent lintas fitur (Keputusan Struktur Repo 30 Nov; R2).
 * Kolom mengikuti ERD v1.8.1 tabel users (schema/migrations/...-m00-platform-akun-master.js).
 * Tanpa kolom email (BR-15). Username disimpan huruf kecil (CHECK users_username_lowercase_check).
 *
 * @property int $id
 * @property string $username
 * @property string $name
 * @property AccountType $account_type
 * @property int|null $study_program_id
 * @property string|null $class
 * @property bool $is_active
 * @property bool $must_change_password
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected $fillable = [
        'username', 'name', 'account_type', 'password', 'study_program_id', 'class',
        'is_active', 'must_change_password', 'password_reset_by', 'password_reset_at',
        'password_reset_identity', 'can_supervise', 'can_examine',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'account_type' => AccountType::class,
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'can_supervise' => 'boolean',
            'can_examine' => 'boolean',
            'password_reset_at' => 'immutable_datetime',
        ];
    }

    protected function username(): Attribute
    {
        return Attribute::make(
            set: fn (string $value) => mb_strtolower(trim($value)),
        );
    }

    public function isBaaf(): bool
    {
        return $this->account_type === AccountType::Baaf;
    }

    public function isCoordinator(): bool
    {
        return $this->account_type === AccountType::Coordinator;
    }

    /** Koordinator TA aktif untuk prodi tertentu (batas prodi, Route API R3). */
    public function isCoordinatorOf(int $studyProgramId): bool
    {
        return $this->isCoordinator() && $this->is_active && $this->study_program_id === $studyProgramId;
    }
}
