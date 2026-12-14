<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\MasterData\Services;

use App\Modules\Modul1\Features\MasterData\Models\Room;

/**
 * Ruangan (FR-M00-04). Hak akses (BAAF) dicek di pemanggil. Ruangan yang sudah dipakai
 * jadwal Modul 2 tidak bisa dihapus: FK RESTRICT → SQLSTATE 23503 → 409 di handler
 * global (bootstrap/app.php). Pengganti hapus = nonaktifkan.
 */
final class RoomService
{
    /** @param array{name: string, location: string, capacity: int, is_active?: bool} $data */
    public function create(array $data): Room
    {
        return Room::query()->create($data)->refresh();
    }

    /** @param array{name: string, location: string, capacity: int} $data */
    public function update(Room $room, array $data): Room
    {
        $room->fill($data)->save();

        return $room->refresh();
    }

    public function setActive(Room $room, bool $active): Room
    {
        $room->forceFill(['is_active' => $active])->save();

        return $room->refresh();
    }

    public function delete(Room $room): void
    {
        $room->delete();
    }
}
