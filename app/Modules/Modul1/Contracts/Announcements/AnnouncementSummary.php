<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Contracts\Announcements;

use DateTimeImmutable;

final readonly class AnnouncementSummary
{
    public function __construct(
        public int $id,
        public string $category,
        public string $categoryLabel,
        public string $title,
        public string $excerpt,
        public bool $pinned,
        public DateTimeImmutable $publishedAt,
        public DateTimeImmutable $expiresAt,
        public ?int $attachmentFileId,
        public ?string $attachmentName,
        public ?int $attachmentSize,
        public string $url,
    ) {}
}
