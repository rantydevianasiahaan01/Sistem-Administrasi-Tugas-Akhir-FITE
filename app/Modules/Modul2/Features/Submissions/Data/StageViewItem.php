<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Submissions\Data;

/**
 * Representasi tampilan satu kegiatan/tahap asesmen TA untuk kelompok (F06.1).
 */
final readonly class StageViewItem
{
    /**
     * @param  'completed'|'active'|'locked'  $state
     * @param  list<ApprovalStep>  $approvalChain
     */
    public function __construct(
        public int $id,
        public string $name,
        public int $order,
        public string $phaseCode,
        public string $phaseLabel,
        public string $state,
        public bool $isBackedByContract,
        public array $approvalChain,
    ) {}

    public function isActive(): bool
    {
        return $this->state === 'active';
    }

    public function isCompleted(): bool
    {
        return $this->state === 'completed';
    }

    public function isLocked(): bool
    {
        return $this->state === 'locked';
    }
}
