<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Files;

use DateTimeImmutable;

final readonly class SignedFileUrl
{
    public function __construct(
        public string $url,
        public DateTimeImmutable $expiresAt,
    ) {}
}
