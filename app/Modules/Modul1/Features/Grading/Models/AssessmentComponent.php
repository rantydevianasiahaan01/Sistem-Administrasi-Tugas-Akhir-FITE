<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grading\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Komponen nilai berpohon per fase (assessment_components, FR-M01-06). Bobot anak satu induk = 100%;
 * bobot komponen puncak satu fase = 100%. `rubric` = [{label, description, max_score}] (total max_score = 100).
 *
 * @property int $id
 * @property int $study_program_id
 * @property int $academic_period_id
 * @property string $phase ta_1|ta_2
 * @property int|null $parent_id
 * @property string $name
 * @property string $weight
 * @property string $responsible_role supervisor|examiner_1|examiner_2|coordinator
 * @property list<array{label:string, description:?string, max_score:float}>|null $rubric
 */
final class AssessmentComponent extends Model
{
    protected $table = 'assessment_components';

    protected $fillable = ['study_program_id', 'academic_period_id', 'phase', 'parent_id', 'name', 'weight', 'responsible_role', 'rubric'];

    protected function casts(): array
    {
        return ['rubric' => 'array'];
    }

    /** @return HasMany<ComponentAssessorShare, $this> */
    public function shares(): HasMany
    {
        return $this->hasMany(ComponentAssessorShare::class, 'assessment_component_id')->orderBy('id');
    }
}
