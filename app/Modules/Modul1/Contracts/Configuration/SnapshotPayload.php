<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Contracts\Configuration;

final readonly class SnapshotPayload
{
    /** @param array<string,mixed> $snapshot */
    public function __construct(
        public int $version,
        public array $snapshot,
    ) {}
}
