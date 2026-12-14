<?php

declare(strict_types=1);

// Disalin apa adanya dari Spesifikasi Kontrak Publik Modul 1 v1.0 (30 Nov 2026) §3.
// Bila berkas ini sudah ada di repo (pekerjaan F3), pakai yang di repo.

namespace App\Contracts\Modul1\Files;

/** Diimplementasikan fitur pemilik file. Modul 2 mendaftarkannya lewat tag `modul1.file_access`. */
interface FileAccessResolver
{
    /** null = file ini bukan milik fitur saya; true/false = keputusan hak akses. */
    public function resolve(int $fileId, int $userId, FileAction $action): ?bool;
}
