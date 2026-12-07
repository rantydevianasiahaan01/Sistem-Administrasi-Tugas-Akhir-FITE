<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\UserManagement\Data;

use App\Models\AccountType;
use App\Models\User;

/**
 * Pilihan peran di Akun Pengguna (BAAF). Jenis akun tetap AccountType; "Dosen Pembimbing" dan "Dosen Penguji" adalah
 * akun Dosen dengan kemampuan users.can_supervise / can_examine. Penugasan nyata per kelompok tetap di group_lecturers.
 */
final class AccountRole
{
    /** @var array<string, array{label: string, type: AccountType, supervise: bool, examine: bool}> */
    public const OPTIONS = [
        'mahasiswa' => ['label' => 'Mahasiswa', 'type' => AccountType::Student, 'supervise' => false, 'examine' => false],
        'dosen' => ['label' => 'Dosen (pembimbing & penguji)', 'type' => AccountType::Lecturer, 'supervise' => true, 'examine' => true],
        'dosen_pembimbing' => ['label' => 'Dosen Pembimbing', 'type' => AccountType::Lecturer, 'supervise' => true, 'examine' => false],
        'dosen_penguji' => ['label' => 'Dosen Penguji', 'type' => AccountType::Lecturer, 'supervise' => false, 'examine' => true],
        'koordinator' => ['label' => 'Koordinator TA', 'type' => AccountType::Coordinator, 'supervise' => false, 'examine' => false],
        'baaf' => ['label' => 'BAAF', 'type' => AccountType::Baaf, 'supervise' => false, 'examine' => false],
    ];

    /** Peran yang boleh diisi lewat impor Excel (Koordinator TA dan BAAF dibuat satu per satu). */
    public const IMPORTABLE = ['mahasiswa', 'dosen', 'dosen_pembimbing', 'dosen_penguji'];

    /** @return list<string> */
    public static function keys(): array
    {
        return array_keys(self::OPTIONS);
    }

    public static function type(string $key): AccountType
    {
        return (self::OPTIONS[$key] ?? throw new \InvalidArgumentException("Peran tidak dikenal: $key"))['type'];
    }

    /** @return array{can_supervise: bool, can_examine: bool} */
    public static function capabilities(string $key): array
    {
        $o = self::OPTIONS[$key];

        return ['can_supervise' => $o['supervise'], 'can_examine' => $o['examine']];
    }

    public static function of(User $user): string
    {
        return match ($user->account_type) {
            AccountType::Lecturer => match (true) {
                $user->can_supervise && ! $user->can_examine => 'dosen_pembimbing',
                ! $user->can_supervise && $user->can_examine => 'dosen_penguji',
                default => 'dosen',
            },
            default => (string) $user->account_type->roleName(),
        };
    }

    public static function label(User $user): string
    {
        $key = self::of($user);

        return $key === 'dosen' ? 'Dosen' : self::OPTIONS[$key]['label'];
    }

    /** Teks peran dari berkas impor → kunci peran. */
    public static function fromText(string $text): ?string
    {
        $t = trim(preg_replace('/\s+/', ' ', mb_strtolower(str_replace(['_', '-'], ' ', $text))) ?? '');

        return match ($t) {
            'mahasiswa', 'mhs' => 'mahasiswa',
            'dosen', 'dosen pembimbing dan penguji', 'dosen pembimbing & penguji' => 'dosen',
            'dosen pembimbing', 'pembimbing' => 'dosen_pembimbing',
            'dosen penguji', 'penguji' => 'dosen_penguji',
            'koordinator', 'koordinator ta' => 'koordinator',
            'baaf' => 'baaf',
            default => null,
        };
    }
}
