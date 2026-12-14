<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Models;

use Illuminate\Database\Eloquent\Model;

/** Tautan rapat dan rekaman sidang daring (F08.10). Tabel: online_sessions (ERD Modul 2 v2.1). */
final class OnlineSession extends Model
{
    protected $table = 'online_sessions';

    protected $fillable = ['assessment_schedule_id', 'meeting_url', 'recording_url', 'updated_by'];

    protected function casts(): array
    {
        return [
            'assessment_schedule_id' => 'integer',
            'updated_by' => 'integer',
        ];
    }
}
