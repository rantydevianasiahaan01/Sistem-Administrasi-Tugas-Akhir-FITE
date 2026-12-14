<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grading\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Porsi penilai per komponen (ERD v1.8.1 `component_assessor_shares`; tanpa timestamps).
 * Contoh: Nilai Penguji = examiner_1 50% + examiner_2 50%.
 *
 * @property int $id
 * @property int $assessment_component_id
 * @property string $assessor_role
 * @property float $share
 */
final class ComponentAssessorShare extends Model
{
    public $timestamps = false;

    protected $table = 'component_assessor_shares';

    protected $fillable = ['assessment_component_id', 'assessor_role', 'share'];

    protected function casts(): array
    {
        return ['share' => 'float'];
    }
}
