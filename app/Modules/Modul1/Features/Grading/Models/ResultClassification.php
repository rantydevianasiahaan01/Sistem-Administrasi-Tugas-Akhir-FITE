<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grading\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Klasifikasi hasil sidang (result_classifications, FR-M01-07), mis. Lulus tanpa revisi / dengan revisi / Tidak lulus.
 *
 * @property int $id
 * @property int $study_program_id
 * @property int $academic_period_id
 * @property string $name
 * @property string|null $description
 * @property int $order
 */
final class ResultClassification extends Model
{
    protected $table = 'result_classifications';

    protected $fillable = ['study_program_id', 'academic_period_id', 'name', 'description', 'order'];
}
