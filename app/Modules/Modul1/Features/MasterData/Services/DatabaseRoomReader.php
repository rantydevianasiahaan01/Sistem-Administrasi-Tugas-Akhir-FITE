<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\MasterData\Services;

use App\Contracts\Modul1\MasterData\RoomData;
use App\Contracts\Modul1\MasterData\RoomReader;
use App\Modules\Modul1\Features\MasterData\Models\Room;

/** Implementasi asli kontrak publik RoomReader (Spesifikasi Kontrak §3.9), dipakai Modul 2. */
final class DatabaseRoomReader implements RoomReader
{
    public function all(bool $activeOnly = true): array
    {
        return Room::query()
            ->when($activeOnly, fn ($q) => $q->where('is_active', true))
            ->orderBy('name')
            ->get()
            ->map(fn (Room $r) => $this->toData($r))
            ->values()
            ->all();
    }

    public function find(int $roomId): ?RoomData
    {
        $room = Room::query()->find($roomId);

        return $room ? $this->toData($room) : null;
    }

    private function toData(Room $r): RoomData
    {
        return new RoomData($r->id, $r->name, $r->location, $r->capacity, $r->is_active);
    }
}
