<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Auth\Services;

use App\Modules\Modul1\Contracts\Auth\SessionTerminator;
use Illuminate\Support\Facades\DB;

/**
 * Implementasi SessionTerminator milik fitur Auth (pemilik tabel sessions dan
 * personal_access_tokens). Dipakai UserManagement saat reset kata sandi dan
 * penonaktifan akun (FR-M00-03 AC3, FR-M00-01 AC4).
 * Mensyaratkan SESSION_DRIVER=database (Panduan v4 §10.5).
 */
final class DatabaseSessionTerminator implements SessionTerminator
{
    public function terminateAll(int $userId): void
    {
        DB::table('sessions')->where('user_id', $userId)->delete();
        DB::table('personal_access_tokens')
            ->where('tokenable_type', \App\Models\User::class)
            ->where('tokenable_id', $userId)
            ->delete();
    }
}
