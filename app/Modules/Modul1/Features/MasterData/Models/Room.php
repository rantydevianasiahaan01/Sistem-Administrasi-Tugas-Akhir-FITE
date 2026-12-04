<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\MasterData\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Ruangan untuk penjadwalan seminar/sidang Modul 2 (FR-M00-04). Dikelola BAAF.
 *
 * @property int $id
 * @property string $name
 * @property string $location
 * @property int $capacity
 * @property bool $is_active
 */
final class Room extends Model
{
    protected $table = 'rooms';

    protected $fillable = ['name', 'location', 'capacity', 'is_active'];

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['capacity' => 'integer', 'is_active' => 'boolean'];
    }
}
