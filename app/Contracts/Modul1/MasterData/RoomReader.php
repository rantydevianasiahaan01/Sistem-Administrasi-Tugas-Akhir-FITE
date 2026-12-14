<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\MasterData;

interface RoomReader
{
    /** @return list<RoomData> urut nama */
    public function all(bool $activeOnly = true): array;

    public function find(int $roomId): ?RoomData;
}
