<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Contracts\Titles;

use DateTimeImmutable;

final readonly class TitleProposalSummary
{
    /** @param string $status pending_lecturer | selected | approved | rejected */
    public function __construct(
        public int $id,
        public int $groupId,
        public string $title,
        public string $status,
        public string $statusLabel,
        public DateTimeImmutable $submittedAt,
        public ?string $selectedByName,
        public ?string $note,
    ) {}

    public function isActive(): bool
    {
        return $this->status !== 'rejected';
    }
}
