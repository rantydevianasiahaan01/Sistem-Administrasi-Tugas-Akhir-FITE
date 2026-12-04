<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Data;

/**
 * Status konfirmasi empat dosen atas berita acara sidang (AC-F08.6-04, AC-F08.6-05).
 */
final readonly class MinutesEndorsementStatus
{
    /**
     * @param  list<string>  $confirmedRoles
     * @param  list<string>  $pendingRoles
     */
    public function __construct(
        public MinutesStatus $status,
        public array $confirmedRoles,
        public array $pendingRoles,
        public bool $isFullyConfirmed,
        public ?MinutesFollowUp $followUp,
    ) {}
}
