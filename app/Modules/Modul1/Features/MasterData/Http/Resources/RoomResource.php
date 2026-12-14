<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\MasterData\Http\Resources;

use App\Modules\Modul1\Features\MasterData\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Room */
final class RoomResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'location' => $this->location,
            'capacity' => $this->capacity,
            'is_active' => $this->is_active,
        ];
    }
}
