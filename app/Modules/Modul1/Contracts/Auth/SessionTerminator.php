<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Contracts\Auth;

/**
 * Kontrak internal (disediakan fitur Auth). Dipakai UserManagement saat BAAF me-reset
 * kata sandi atau menonaktifkan akun, supaya sesi web dan token API pemilik akun berakhir.
 */
interface SessionTerminator
{
    /** Menghapus semua sesi web dan token Sanctum milik pengguna. */
    public function terminateAll(int $userId): void;
}
