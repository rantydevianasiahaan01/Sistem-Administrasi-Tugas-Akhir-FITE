<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Models;

use Illuminate\Database\Eloquent\Model;

/** Daftar hadir berversi (F08.2). Tabel: attendance_sheets (ERD Modul 2 v2.1). */
final class AttendanceSheet extends Model
{
    protected $table = 'attendance_sheets';

    protected $fillable = ['assessment_schedule_id', 'version', 'file_id', 'uploaded_by', 'uploaded_at'];

    protected function casts(): array
    {
        return [
            'assessment_schedule_id' => 'integer',
            'version' => 'integer',
            'file_id' => 'integer',
            'uploaded_by' => 'integer',
            'uploaded_at' => 'datetime',
        ];
    }
}
