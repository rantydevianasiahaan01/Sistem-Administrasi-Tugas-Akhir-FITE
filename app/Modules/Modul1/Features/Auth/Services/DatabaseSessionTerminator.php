<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Auth\Services;

use App\Models\User;
use App\Modules\Modul1\Contracts\Auth\SessionTerminator;
use Illuminate\Support\Facades\DB;

/**
 * Mengakhiri sesi web (driver session `database`, S-10.5) dan token Sanctum.
 * terminateAll dipakai UserManagement (reset kata sandi, nonaktifkan akun);
 * terminateOthers dipakai Auth saat pemilik mengganti kata sandinya sendiri.
 */
final class DatabaseSessionTerminator implements SessionTerminator
{
    public function terminateAll(int $userId): void
    {
        $this->terminateOthers($userId, null, null);
    }

    /** Seperti terminateAll, tetapi sesi dan token yang sedang dipakai tidak dihapus. */
    public function terminateOthers(int $userId, ?string $keepSessionId, ?int $keepTokenId): void
    {
        DB::table('sessions')
            ->where('user_id', $userId)
            ->when($keepSessionId !== null, fn ($q) => $q->where('id', '<>', $keepSessionId))
            ->delete();

        DB::table('personal_access_tokens')
            ->where('tokenable_type', User::class)
            ->where('tokenable_id', $userId)
            ->when($keepTokenId !== null, fn ($q) => $q->where('id', '<>', $keepTokenId))
            ->delete();
    }
}
