<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grading\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Satu rentang huruf skala nilai prodi-periode (ERD v1.8.1 `grade_scales`; FR-M01-07).
 * `min_score`/`max_score` inklusif (2 desimal). `is_min_pass` = huruf minimum lulus;
 * `is_max_extra_window` = huruf tertinggi yang boleh diberikan pada jendela Tambahan.
 *
 * @property int $id
 * @property int $study_program_id
 * @property int $academic_period_id
 * @property string $letter
 * @property float $grade_point
 * @property float $min_score
 * @property float $max_score
 * @property bool $is_min_pass
 * @property bool $is_max_extra_window
 */
final class GradeScale extends Model
{
    protected $table = 'grade_scales';

    protected $fillable = [
        'study_program_id', 'academic_period_id', 'letter', 'grade_point', 'min_score', 'max_score',
        'is_min_pass', 'is_max_extra_window',
    ];

    protected function casts(): array
    {
        return [
            'grade_point' => 'float',
            'min_score' => 'float',
            'max_score' => 'float',
            'is_min_pass' => 'boolean',
            'is_max_extra_window' => 'boolean',
        ];
    }
}
