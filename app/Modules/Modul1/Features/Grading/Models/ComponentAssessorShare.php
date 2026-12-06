<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grading\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Porsi penilai per komponen (component_assessor_shares): total porsi satu komponen = 100%.
 *
 * @property int $id
 * @property int $assessment_component_id
 * @property string $assessor_role
 * @property string $share
 */
final class ComponentAssessorShare extends Model
{
    public $timestamps = false;

    protected $table = 'component_assessor_shares';

    protected $fillable = ['assessment_component_id', 'assessor_role', 'share'];
}
