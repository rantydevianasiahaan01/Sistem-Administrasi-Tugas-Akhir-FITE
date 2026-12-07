<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Guidance\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Kehadiran pada MoM (mom_attendances): anggota (present/excused/absent) dan dosen narasumber (present).
 *
 * @property int $id
 * @property int $mom_id
 * @property int $user_id
 * @property string $participant_type member|lecturer
 * @property string $attendance_status present|excused|absent
 */
final class MomAttendance extends Model
{
    public $timestamps = false;

    protected $table = 'mom_attendances';

    protected $fillable = ['mom_id', 'user_id', 'participant_type', 'attendance_status'];
}
