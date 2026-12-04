<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Contracts\Registration;

/**
 * Kontrak internal (disediakan Registration, dipakai Dashboard). Jumlah pendaftaran per status
 * tanpa membaca ta_registrations langsung (R2).
 */
interface RegistrationQueueReader
{
    /** Pendaftaran berstatus `pending` (menunggu verifikasi Koordinator) di periode itu. */
    public function pendingCount(int $periodId): int;

    /** Pendaftaran berstatus `eligible` di periode itu. */
    public function eligibleCount(int $periodId): int;

    /** Pendaftaran yang sudah diajukan (semua status selain `draft`) di periode itu; Beranda BAAF. */
    public function submittedCount(int $periodId): int;

    /**
     * Nama mahasiswa yang pendaftarannya menunggu verifikasi (terlama dulu); Beranda Koordinator (Figma K01).
     *
     * @return list<string>
     */
    public function pendingStudentNames(int $periodId, int $limit = 3): array;
}
