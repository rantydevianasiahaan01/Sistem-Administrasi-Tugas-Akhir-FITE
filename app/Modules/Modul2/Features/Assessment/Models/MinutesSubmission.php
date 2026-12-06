<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Models;

use App\Modules\Modul2\Features\Assessment\Data\AssessmentOutcome;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Berkas berita acara berversi yang diunggah Ketua Sidang (F08.6). Tabel: minutes_submissions (ERD Modul 2 v2.1). */
final class MinutesSubmission extends Model
{
    protected $table = 'minutes_submissions';

    protected $fillable = ['assessment_schedule_id', 'version', 'minutes_number', 'outcome', 'file_id', 'submitted_by', 'submitted_at'];

    protected function casts(): array
    {
        return [
            'assessment_schedule_id' => 'integer',
            'version' => 'integer',
            'outcome' => AssessmentOutcome::class,
            'file_id' => 'integer',
            'submitted_by' => 'integer',
            'submitted_at' => 'datetime',
        ];
    }

    public function confirmations(): HasMany
    {
        return $this->hasMany(MinutesConfirmation::class, 'minutes_submission_id');
    }
}
