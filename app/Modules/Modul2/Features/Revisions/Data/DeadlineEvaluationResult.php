<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Revisions\Data;

/**
 * Keputusan pemeriksaan jadwal pengingat dan eskalasi tenggat revisi (F09.4 v2.1).
 */
final readonly class DeadlineEvaluationResult
{
    /**
     * @param  list<int>  $reminderRecipientIds  ID mahasiswa yang perlu dikirimi pengingat
     */
    public function __construct(
        public array $reminderRecipientIds,
        public ?int $escalationRecipientId,
    ) {}

    public function shouldSendReminder(): bool
    {
        return $this->reminderRecipientIds !== [];
    }

    public function shouldSendEscalation(): bool
    {
        return $this->escalationRecipientId !== null;
    }
}
