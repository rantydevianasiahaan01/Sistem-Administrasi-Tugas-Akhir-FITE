<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\FinalGrades\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Sanggahan nilai akhir oleh mahasiswa (F10.5). Tabel: grade_appeals (ERD Modul 2 v2.1). */
final class GradeAppeal extends Model
{
    protected $table = 'grade_appeals';

    protected $fillable = ['final_grade_id', 'submitted_by', 'reason', 'status', 'decision_note', 'decided_by', 'decided_at'];

    protected function casts(): array
    {
        return [
            'final_grade_id' => 'integer',
            'submitted_by' => 'integer',
            'decided_by' => 'integer',
            'decided_at' => 'datetime',
        ];
    }

    public function finalGrade(): BelongsTo
    {
        return $this->belongsTo(FinalGrade::class, 'final_grade_id');
    }
}
