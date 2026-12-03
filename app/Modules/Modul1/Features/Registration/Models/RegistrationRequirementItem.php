<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Registration\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Isian satu syarat kelayakan pada pendaftaran (ERD registration_requirement_items).
 *
 * @property int $id
 * @property int $ta_registration_id
 * @property int $eligibility_requirement_id
 * @property string|null $value
 * @property string|null $selected_alternative
 * @property int|null $proof_file_id
 * @property string|null $check_result met|not_met
 * @property bool $needs_fix
 */
final class RegistrationRequirementItem extends Model
{
    protected $table = 'registration_requirement_items';

    protected $fillable = [
        'ta_registration_id', 'eligibility_requirement_id', 'selected_alternative',
        'value', 'proof_file_id', 'check_result', 'needs_fix',
    ];

    protected function casts(): array
    {
        return ['needs_fix' => 'boolean', 'proof_file_id' => 'integer'];
    }

    public function requirement(): BelongsTo
    {
        return $this->belongsTo(EligibilityRequirement::class, 'eligibility_requirement_id');
    }
}
