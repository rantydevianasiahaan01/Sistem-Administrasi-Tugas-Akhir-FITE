<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grading\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Skala nilai huruf (grade_scales, FR-M01-07): rentang 0–100 tanpa celah/tumpang tindih, satu batas lulus minimum.
 *
 * @property int $id
 * @property int $study_program_id
 * @property int $academic_period_id
 * @property string $letter
 * @property string $grade_point
 * @property string $min_score
 * @property string $max_score
 * @property bool $is_min_pass
 * @property bool $is_max_extra_window
 */
final class GradeScale extends Model
{
    protected $table = 'grade_scales';

    protected $fillable = ['study_program_id', 'academic_period_id', 'letter', 'grade_point', 'min_score', 'max_score', 'is_min_pass', 'is_max_extra_window'];

    protected function casts(): array
    {
        return ['is_min_pass' => 'boolean', 'is_max_extra_window' => 'boolean'];
    }
}
