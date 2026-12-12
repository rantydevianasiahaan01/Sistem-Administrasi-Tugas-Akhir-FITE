<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\FinalGrades\Models;

use App\Modules\Modul2\Features\FinalGrades\Data\PhaseCode;
use Illuminate\Database\Eloquent\Model;

/** Nilai administrasi per mahasiswa dan tahap (F10.1). Tabel: administration_scores (ERD Modul 2 v2.1). */
final class AdministrationScore extends Model
{
    protected $table = 'administration_scores';

    protected $fillable = ['ta_group_id', 'student_id', 'phase', 'assessment_component_id', 'score', 'note', 'entered_by'];

    protected function casts(): array
    {
        return [
            'ta_group_id' => 'integer',
            'student_id' => 'integer',
            'phase' => PhaseCode::class,
            'assessment_component_id' => 'integer',
            'score' => 'decimal:2',
            'entered_by' => 'integer',
        ];
    }
}
