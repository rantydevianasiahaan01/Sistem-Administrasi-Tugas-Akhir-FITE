<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Progress;

final readonly class GuidanceProgress
{
    public function __construct(
        public int $validCount,
        public int $minimum,
    ) {}
}
