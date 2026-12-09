<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Graduation\Models;

use Illuminate\Database\Eloquent\Model;

/** STMS dan SKL per mahasiswa yang diterbitkan BAAF (F11.3, F11.4). Tabel: graduation_letters (ERD Modul 2 v2.0, M11). */
final class GraduationLetter extends Model
{
    public const TYPE_STMS = 'stms';

    public const TYPE_SKL = 'skl';

    protected $table = 'graduation_letters';

    protected $fillable = ['ta_group_id', 'student_id', 'type', 'letter_number', 'file_id', 'assessment_result_id', 'final_grade_id', 'is_yudisium_ready', 'issued_by', 'issued_on'];

    protected function casts(): array
    {
        return [
            'ta_group_id' => 'integer',
            'student_id' => 'integer',
            'file_id' => 'integer',
            'assessment_result_id' => 'integer',
            'final_grade_id' => 'integer',
            'is_yudisium_ready' => 'boolean',
            'issued_by' => 'integer',
            'issued_on' => 'date',
        ];
    }
}
