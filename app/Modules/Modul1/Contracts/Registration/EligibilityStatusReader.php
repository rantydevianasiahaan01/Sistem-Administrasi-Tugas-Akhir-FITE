<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Contracts\Registration;

/**
 * Kontrak internal (disediakan Registration). Dipakai Grouping: hanya mahasiswa Layak
 * yang boleh dipetakan ke kelompok (BR-17, FR-M03-02 AC2). group_members.ta_registration_id
 * diisi dari registrationId.
 */
interface EligibilityStatusReader
{
    public function eligibleRegistration(int $studentId, int $periodId): ?EligibleStudent;

    /** @return list<EligibleStudent> mahasiswa Layak di periode itu */
    public function eligibleStudents(int $periodId): array;
}
