<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Data;

/**
 * Hasil aksi konfirmasi berita acara (F08.6 v2.1).
 * Keputusan resmi ($decision) baru terbentuk ketika seluruh dosen wajib telah mengonfirmasi.
 */
final readonly class MinutesConfirmationOutcome
{
    /**
     * @param  list<MinutesConfirmerRole>  $pendingRoles
     */
    public function __construct(
        public MinutesConfirmation $confirmation,
        public array $pendingRoles,
        public ?AssessmentDecision $decision,
    ) {}

    public function isComplete(): bool
    {
        return $this->decision !== null;
    }
}
