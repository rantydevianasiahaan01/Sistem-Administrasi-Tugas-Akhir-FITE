<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Revisions\Models;

use App\Modules\Modul2\Features\Assessment\Models\AssessmentResult;
use App\Modules\Modul2\Features\Revisions\Data\RevisionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Revisi pasca sidang untuk satu kelompok (F09.1, F09.4). Tabel: revisions (ERD Modul 2 v2.1). */
final class Revision extends Model
{
    protected $table = 'revisions';

    protected $fillable = ['assessment_result_id', 'ta_group_id', 'due_date', 'status', 'completed_at', 'decision_history', 'due_set_by', 'due_set_at'];

    protected function casts(): array
    {
        return [
            'assessment_result_id' => 'integer',
            'ta_group_id' => 'integer',
            'due_date' => 'date',
            'status' => RevisionStatus::class,
            'completed_at' => 'datetime',
            'decision_history' => 'array',
            'due_set_by' => 'integer',
            'due_set_at' => 'datetime',
        ];
    }

    public function assessmentResult(): BelongsTo
    {
        return $this->belongsTo(AssessmentResult::class, 'assessment_result_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(RevisionSubmission::class, 'revision_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(RevisionNotification::class, 'revision_id');
    }
}
