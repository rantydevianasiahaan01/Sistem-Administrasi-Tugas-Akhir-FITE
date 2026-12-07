<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Guidance\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * Jadwal bimbingan (guidance_schedules, FR-M04-01). Status: pending → confirmed / rejected / rescheduled;
 * rescheduled → confirmed saat kelompok menerima usulan waktu pembimbing.
 *
 * @property int $id
 * @property int $ta_group_id
 * @property int $requested_by
 * @property int $lecturer_id
 * @property CarbonImmutable $scheduled_at
 * @property string $mode
 * @property string $location_or_link
 * @property string $agenda
 * @property string $status
 * @property CarbonImmutable|null $proposed_at
 * @property string|null $reject_reason
 * @property CarbonImmutable|null $confirmed_at
 */
final class GuidanceSchedule extends Model
{
    protected $table = 'guidance_schedules';

    protected $fillable = ['ta_group_id', 'requested_by', 'lecturer_id', 'scheduled_at', 'mode', 'location_or_link', 'agenda', 'status', 'proposed_at', 'reject_reason', 'confirmed_at'];

    protected $attributes = ['status' => 'pending'];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'immutable_datetime',
            'proposed_at' => 'immutable_datetime',
            'confirmed_at' => 'immutable_datetime',
        ];
    }
}
