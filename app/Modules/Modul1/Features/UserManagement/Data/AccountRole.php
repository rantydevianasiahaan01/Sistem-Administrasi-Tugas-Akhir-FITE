<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\UserManagement\Data;

use App\Models\AccountType;
use App\Models\User;

/**
 * Peran akun di Akun Pengguna (BAAF). Pilihan saat membuat/mengubah akun: Mahasiswa, Dosen, Koordinator TA.
 * Dosen tidak dibedakan menjadi pembimbing/penguji di akun: siapa membimbing atau menguji ditentukan Koordinator TA
 * per kelompok (group_lecturers). Akun BAAF tetap ada (dibuat saat instalasi), tetapi tidak dibuat dari halaman ini.
 */
final class AccountRole
{
    /** @var array<string, array{label: string, type: AccountType}> */
    public const OPTIONS = [
        'mahasiswa' => ['label' => 'Mahasiswa', 'type' => AccountType::Student],
        'dosen' => ['label' => 'Dosen', 'type' => AccountType::Lecturer],
        'koordinator' => ['label' => 'Koordinator TA', 'type' => AccountType::Coordinator],
        'baaf' => ['label' => 'BAAF', 'type' => AccountType::Baaf],
    ];

    /** Peran yang dapat dipilih BAAF saat membuat atau mengubah akun (masukan 7 Des 2026 malam). */
    public const SELECTABLE = ['mahasiswa', 'dosen', 'koordinator'];

    /** Peran yang boleh diisi lewat impor Excel. */
    public const IMPORTABLE = ['mahasiswa', 'dosen', 'koordinator'];

    /** @return list<string> */
    public static function keys(): array
    {
        return array_keys(self::OPTIONS);
    }

    public static function type(string $key): AccountType
    {
        return (self::OPTIONS[$key] ?? throw new \InvalidArgumentException("Peran tidak dikenal: $key"))['type'];
    }

    public static function of(User $user): string
    {
        return (string) $user->account_type->roleName();
    }

    public static function label(User $user): string
    {
        return self::OPTIONS[self::of($user)]['label'] ?? $user->account_type->label();
    }

    /** Teks peran dari berkas impor → kunci peran. "Dosen Pembimbing/Penguji" diperlakukan sebagai Dosen. */
    public static function fromText(string $text): ?string
    {
        $t = trim(preg_replace('/\s+/', ' ', mb_strtolower(str_replace(['_', '-'], ' ', $text))) ?? '');

        return match ($t) {
            'mahasiswa', 'mhs' => 'mahasiswa',
            'dosen', 'dosen pembimbing', 'dosen penguji', 'pembimbing', 'penguji' => 'dosen',
            'koordinator', 'koordinator ta' => 'koordinator',
            'baaf' => 'baaf',
            default => null,
        };
    }
}
