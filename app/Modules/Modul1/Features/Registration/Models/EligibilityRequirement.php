<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Registration\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Syarat kelayakan per prodi-periode (ERD eligibility_requirements; FR-M01-05).
 * Pemilik tabel: fitur Registration (Route API v3 §5 — CP/eligibility-requirements).
 *
 * @property int $id
 * @property string $name
 * @property string $value_type number|letter|file_only
 * @property string|null $min_value
 * @property list<string>|null $alternatives
 * @property bool $requires_proof
 * @property bool $is_active
 */
final class EligibilityRequirement extends Model
{
    protected $table = 'eligibility_requirements';

    protected $fillable = [
        'study_program_id', 'academic_period_id', 'name', 'value_type', 'min_value',
        'alternatives', 'requires_proof', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'study_program_id' => 'integer', 'academic_period_id' => 'integer',
            'alternatives' => 'array', 'requires_proof' => 'boolean', 'is_active' => 'boolean',
        ];
    }
}
