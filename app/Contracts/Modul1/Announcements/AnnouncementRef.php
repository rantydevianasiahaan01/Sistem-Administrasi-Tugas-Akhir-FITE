<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Announcements;

use DateTimeImmutable;

final readonly class AnnouncementRef
{
    public function __construct(
        public int $id,
        public string $title,
        public DateTimeImmutable $publishedAt,
    ) {}
}
