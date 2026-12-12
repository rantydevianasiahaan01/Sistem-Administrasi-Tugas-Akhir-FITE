<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Files;

use DateTimeImmutable;

final readonly class FileMetadata
{
    public function __construct(
        public int $id,
        public string $originalName,
        public string $storedName,
        public string $mimeType,
        public int $size,
        public string $checksumSha256,
        public int $version,
        public bool $isActive,
        public int $uploadedBy,
        public ?int $groupId,
        public ?int $stageId,
        public DateTimeImmutable $uploadedAt,
    ) {}
}
