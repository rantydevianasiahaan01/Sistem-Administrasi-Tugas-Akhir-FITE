<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\FinalGrades\Models;

use App\Modules\Modul2\Features\FinalGrades\Data\PhaseCode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Nilai akhir per mahasiswa dan tahap (F10.2, F10.3). Tabel: final_grades (ERD Modul 2 v2.1). */
final class FinalGrade extends Model
{
    protected $table = 'final_grades';

    protected $fillable = ['ta_group_id', 'student_id', 'academic_period_id', 'phase', 'defense_score', 'supervision_score', 'examination_score', 'administration_score', 'final_score', 'letter', 'status', 'finalized_by', 'finalized_at', 'published_at', 'decision_history'];

    protected function casts(): array
    {
        return [
            'ta_group_id' => 'integer',
            'student_id' => 'integer',
            'academic_period_id' => 'integer',
            'phase' => PhaseCode::class,
            'defense_score' => 'decimal:2',
            'supervision_score' => 'decimal:2',
            'examination_score' => 'decimal:2',
            'administration_score' => 'decimal:2',
            'final_score' => 'decimal:2',
            'finalized_by' => 'integer',
            'finalized_at' => 'datetime',
            'published_at' => 'datetime',
            'decision_history' => 'array',
        ];
    }

    public function appeals(): HasMany
    {
        return $this->hasMany(GradeAppeal::class, 'final_grade_id');
    }
}
