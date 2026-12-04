<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Nilai users.account_type (ERD v1.8.1 [S1]) — satu sumber untuk CHECK migrasi,
 * nama peran spatie, dan middleware role:* di Route API.
 */
enum AccountType: string
{
    case Student = 'student';
    case Lecturer = 'lecturer';
    case Coordinator = 'coordinator';
    case Baaf = 'baaf';
    case Service = 'service';

    /** Nama peran spatie (roles.name). Akun layanan tidak punya peran. */
    public function roleName(): ?string
    {
        return match ($this) {
            self::Student => 'mahasiswa',
            self::Lecturer => 'dosen',
            self::Coordinator => 'koordinator',
            self::Baaf => 'baaf',
            self::Service => null,
        };
    }

    public static function fromRoleName(string $role): self
    {
        return match ($role) {
            'mahasiswa' => self::Student,
            'dosen' => self::Lecturer,
            'koordinator' => self::Coordinator,
            'baaf' => self::Baaf,
            default => throw new \InvalidArgumentException("Peran tidak dikenal: $role"),
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Student => 'Mahasiswa',
            self::Lecturer => 'Dosen',
            self::Coordinator => 'Koordinator TA',
            self::Baaf => 'BAAF',
            self::Service => 'Akun layanan',
        };
    }

    /** @return list<string> nama peran spatie yang boleh dibuat lewat Kelola Akun */
    public static function assignableRoleNames(): array
    {
        return ['mahasiswa', 'dosen', 'koordinator', 'baaf'];
    }
}
