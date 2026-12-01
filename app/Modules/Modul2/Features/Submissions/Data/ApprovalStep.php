<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Submissions\Data;

/**
 * Langkah dalam rantai approval pengajuan (BR-03).
 */
enum ApprovalStep: string
{
    case Supervisor = 'supervisor';
    case Baaf = 'baaf';
    case Coordinator = 'coordinator';

    /**
     * Status pengajuan saat menunggu keputusan langkah ini.
     */
    public function pendingStatus(): SubmissionStatus
    {
        return match ($this) {
            self::Supervisor => SubmissionStatus::PendingSupervisor,
            self::Baaf => SubmissionStatus::PendingBaaf,
            self::Coordinator => SubmissionStatus::PendingCoordinator,
        };
    }

    /**
     * Rantai bawaan. Rantai sebenarnya dibaca dari snapshot konfigurasi kelompok (R11).
     *
     * @return list<self>
     */
    public static function defaultChain(): array
    {
        return [self::Supervisor, self::Baaf, self::Coordinator];
    }
}
