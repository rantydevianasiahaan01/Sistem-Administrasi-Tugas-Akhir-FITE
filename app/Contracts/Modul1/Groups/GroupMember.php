<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Groups;

final readonly class GroupMember
{
    public function __construct(
        public int $studentId,
        public string $name,
        public string $username,
    ) {}
}
