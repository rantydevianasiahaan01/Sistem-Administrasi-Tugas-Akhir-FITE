<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Fakes;

use App\Contracts\Modul1\MasterData\RoomData;
use App\Contracts\Modul1\MasterData\RoomReader;

final class FakeRoomReader implements RoomReader
{
    public function all(bool $activeOnly = true): array
    {
        $rooms = array_values(array_filter(
            $this->rooms(),
            static fn (RoomData $r): bool => ! $activeOnly || $r->isActive,
        ));
        usort($rooms, static fn (RoomData $a, RoomData $b): int => strcmp($a->name, $b->name));

        return $rooms;
    }

    public function find(int $roomId): ?RoomData
    {
        foreach ($this->rooms() as $room) {
            if ($room->id === $roomId) {
                return $room;
            }
        }

        return null;
    }

    /** @return list<RoomData> */
    private function rooms(): array
    {
        return [
            new RoomData(1, 'GD 511', 'Gedung 5 Lantai 1', 30, true),
            new RoomData(2, 'GD 512', 'Gedung 5 Lantai 1', 30, true),
            new RoomData(3, 'Lab Rekayasa Perangkat Lunak', 'Gedung 9 Lantai 2', 20, true),
            new RoomData(4, 'GD 711 (renovasi)', 'Gedung 7 Lantai 1', 40, false),
        ];
    }
}
