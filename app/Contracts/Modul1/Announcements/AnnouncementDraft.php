<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Announcements;

use DateTimeImmutable;

final readonly class AnnouncementDraft
{
    /** @param list<int> $studyProgramIds */
    public function __construct(
        public string $category,
        public string $title,
        public string $body,
        public DateTimeImmutable $expiresAt,
        public array $studyProgramIds = [],
        public bool $pinned = false,
    ) {}
}
