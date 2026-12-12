<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Groups;

final readonly class GroupLecturer
{
    public function __construct(
        public int $lecturerId,
        public string $name,
        public GroupRole $role,
    ) {}
}
