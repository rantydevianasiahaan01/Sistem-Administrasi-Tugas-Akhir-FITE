<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Models;

use App\Modules\Modul2\Features\Assessment\Data\FeedbackSheetStatus;
use App\Modules\Modul2\Features\Revisions\Models\RevisionResponse;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Lembar masukan dosen berversi (F08.3). Tabel: feedback_sheets (ERD Modul 2 v2.1). */
final class FeedbackSheet extends Model
{
    protected $table = 'feedback_sheets';

    protected $fillable = ['assessment_schedule_id', 'ta_group_id', 'lecturer_id', 'lecturer_role', 'content', 'feedback_file_id', 'status', 'submitted_at', 'version'];

    protected function casts(): array
    {
        return [
            'assessment_schedule_id' => 'integer',
            'ta_group_id' => 'integer',
            'lecturer_id' => 'integer',
            'feedback_file_id' => 'integer',
            'status' => FeedbackSheetStatus::class,
            'submitted_at' => 'datetime',
            'version' => 'integer',
        ];
    }

    public function responses(): HasMany
    {
        return $this->hasMany(RevisionResponse::class, 'feedback_sheet_id');
    }
}
