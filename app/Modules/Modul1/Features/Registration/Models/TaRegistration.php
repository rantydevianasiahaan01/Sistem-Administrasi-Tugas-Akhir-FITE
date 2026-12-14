<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Registration\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pendaftaran TA mahasiswa per periode (ERD v1.8.1 ta_registrations). Model privat fitur Registration.
 * Status: draft → pending → eligible | needs_fix | ineligible; needs_fix → pending (ajukan ulang).
 *
 * @property int $id
 * @property int $student_id
 * @property int $academic_period_id
 * @property string $status
 * @property list<array<string,mixed>>|null $decision_history
 */
final class TaRegistration extends Model
{
    public const STATUSES = ['draft', 'pending', 'eligible', 'needs_fix', 'ineligible'];

    public const DECISIONS = ['eligible', 'needs_fix', 'ineligible'];

    protected $table = 'ta_registrations';

    protected $fillable = [
        'student_id', 'academic_period_id', 'status', 'submitted_at',
        'decided_by', 'decided_at', 'decision_reason', 'decision_history',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'immutable_datetime',
            'decided_at' => 'immutable_datetime',
            'decision_history' => 'array',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(RegistrationRequirementItem::class, 'ta_registration_id');
    }
}
