<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\MasterData\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** POST/PUT /rooms. Nama unik (rooms_name_unique), kapasitas > 0 (CHECK skema). */
final class RoomRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public static function rulesFor(?int $ignoreId = null, bool $creating = true): array
    {
        return array_filter([
            'name' => ['required', 'string', 'max:100', Rule::unique('rooms', 'name')->ignore($ignoreId)],
            'location' => ['required', 'string', 'max:150'],
            'capacity' => ['required', 'integer', 'min:1', 'max:1000'],
            'is_active' => $creating ? ['sometimes', 'boolean'] : null,
        ]);
    }

    /** @return array<string, string> */
    public static function attributesFor(): array
    {
        return ['name' => 'nama ruangan', 'location' => 'lokasi', 'capacity' => 'kapasitas', 'is_active' => 'status aktif'];
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $room = $this->route('room');

        return self::rulesFor($room?->id, $this->isMethod('POST'));
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['name.unique' => 'Nama ruangan sudah dipakai.'];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return self::attributesFor();
    }
}
