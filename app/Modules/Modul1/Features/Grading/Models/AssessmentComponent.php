<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grading\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Komponen penilaian berpohon per prodi-periode-fase (ERD v1.8.1 `assessment_components`).
 * `parent_id` null = komponen utama fase (mis. NS/NB/NAD); anak = butir di bawahnya.
 * `rubric` = larik {label, description?, max_score} (Spesifikasi Kontrak v1.0 §3.5).
 *
 * @property int $id
 * @property int $study_program_id
 * @property int $academic_period_id
 * @property string $phase
 * @property int|null $parent_id
 * @property string $name
 * @property float $weight
 * @property string $responsible_role
 * @property list<array{label: string, description: string|null, max_score: float}>|null $rubric
 */
final class AssessmentComponent extends Model
{
    protected $table = 'assessment_components';

    protected $fillable = [
        'study_program_id', 'academic_period_id', 'phase', 'parent_id', 'name', 'weight', 'responsible_role', 'rubric',
    ];

    protected function casts(): array
    {
        return [
            'study_program_id' => 'integer',
            'academic_period_id' => 'integer',
            'parent_id' => 'integer',
            'weight' => 'float',
            'rubric' => 'array',
        ];
    }

    /** @return HasMany<ComponentAssessorShare, $this> */
    public function shares(): HasMany
    {
        return $this->hasMany(ComponentAssessorShare::class, 'assessment_component_id')->orderBy('id');
    }
}
