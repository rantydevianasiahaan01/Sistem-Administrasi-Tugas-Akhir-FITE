<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Submissions\Data;

/**
 * Status pengajuan seminar/sidang (Route API v3 §10, usulan).
 */
enum SubmissionStatus: string
{
    case Draft = 'draft';
    case PendingSupervisor = 'pending_supervisor';
    case PendingBaaf = 'pending_baaf';
    case PendingCoordinator = 'pending_coordinator';
    case Approved = 'approved';
    case Rejected = 'rejected';

    /**
     * Langkah approval yang sedang berjalan, atau null bila tidak sedang menunggu keputusan.
     */
    public function currentStep(): ?ApprovalStep
    {
        return match ($this) {
            self::PendingSupervisor => ApprovalStep::Supervisor,
            self::PendingBaaf => ApprovalStep::Baaf,
            self::PendingCoordinator => ApprovalStep::Coordinator,
            default => null,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::PendingSupervisor => 'Menunggu Pembimbing',
            self::PendingBaaf => 'Menunggu verifikasi BAAF',
            self::PendingCoordinator => 'Menunggu Koordinator',
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
        };
    }
}
