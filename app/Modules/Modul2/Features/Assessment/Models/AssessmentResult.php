<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Models;

use App\Modules\Modul2\Features\Assessment\Data\AssessmentOutcome;
use App\Modules\Modul2\Features\Revisions\Models\Revision;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Keputusan hasil asesmen dan nomor berita acara per jadwal (F08.6). Tabel: assessment_results (ERD Modul 2 v2.1). */
final class AssessmentResult extends Model
{
    protected $table = 'assessment_results';

    protected $fillable = ['assessment_schedule_id', 'outcome', 'minutes_number', 'decided_by', 'decided_at', 'status_sent_at', 'minutes_submission_id'];

    protected function casts(): array
    {
        return [
            'assessment_schedule_id' => 'integer',
            'outcome' => AssessmentOutcome::class,
            'decided_by' => 'integer',
            'decided_at' => 'datetime',
            'status_sent_at' => 'datetime',
            'minutes_submission_id' => 'integer',
        ];
    }

    public function minutesSubmission(): BelongsTo
    {
        return $this->belongsTo(MinutesSubmission::class, 'minutes_submission_id');
    }

    public function revision(): HasOne
    {
        return $this->hasOne(Revision::class, 'assessment_result_id');
    }
}
