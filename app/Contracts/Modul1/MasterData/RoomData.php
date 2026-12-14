<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\MasterData;

final readonly class RoomData
{
    public function __construct(
        public int $id,
        public string $name,
        public string $location,
        public int $capacity,
        public bool $isActive,
    ) {}
}
