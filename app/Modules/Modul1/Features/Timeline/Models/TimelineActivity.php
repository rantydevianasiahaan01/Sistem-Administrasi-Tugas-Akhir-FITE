<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Timeline\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Kegiatan timeline per periode (ERD v1.8.1 timeline_activities). Model privat fitur Timeline.
 * Tipe `info` = tanggal penting semester (pengganti kalender semester).
 *
 * @property int $id
 * @property int $academic_period_id
 * @property int|null $stage_id
 * @property string $activity_type ta_activity|info
 * @property string $name
 * @property int $week_number
 * @property \Carbon\CarbonImmutable|null $normal_open_at
 * @property \Carbon\CarbonImmutable|null $normal_close_at
 * @property \Carbon\CarbonImmutable|null $extra_open_at
 * @property \Carbon\CarbonImmutable|null $extra_close_at
 */
final class TimelineActivity extends Model
{
    protected $table = 'timeline_activities';

    protected $fillable = [
        'academic_period_id', 'stage_id', 'activity_type', 'name', 'week_number',
        'normal_open_at', 'normal_close_at', 'extra_open_at', 'extra_close_at',
    ];

    protected function casts(): array
    {
        return [
            'week_number' => 'integer',
            'stage_id' => 'integer',
            'normal_open_at' => 'immutable_datetime',
            'normal_close_at' => 'immutable_datetime',
            'extra_open_at' => 'immutable_datetime',
            'extra_close_at' => 'immutable_datetime',
        ];
    }
}
