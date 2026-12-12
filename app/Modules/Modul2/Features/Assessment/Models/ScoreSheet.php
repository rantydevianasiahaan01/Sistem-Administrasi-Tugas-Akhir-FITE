<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Models;

use App\Modules\Modul2\Features\Assessment\Data\ScoreLockStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Lembar nilai satu penilai untuk satu mahasiswa pada satu komponen (F08.4, F08.5). Tabel: score_sheets (ERD Modul 2 v2.1). */
final class ScoreSheet extends Model
{
    protected $table = 'score_sheets';

    protected $fillable = ['assessment_schedule_id', 'student_id', 'assessor_id', 'assessor_role', 'component', 'total_score', 'status', 'submitted_at', 'decision_history'];

    protected function casts(): array
    {
        return [
            'assessment_schedule_id' => 'integer',
            'student_id' => 'integer',
            'assessor_id' => 'integer',
            'total_score' => 'decimal:2',
            'status' => ScoreLockStatus::class,
            'submitted_at' => 'datetime',
            'decision_history' => 'array',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(ScoreItem::class, 'score_sheet_id');
    }

    public function unlocks(): HasMany
    {
        return $this->hasMany(ScoreUnlock::class, 'score_sheet_id');
    }
}
