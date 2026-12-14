<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\MasterData\Models;

use App\Modules\Modul1\Features\MasterData\Data\PeriodStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Periode akademik per prodi (FR-M00-04). Tanggal mulai menjadi acuan minggu ke-n timeline.
 *
 * @property int $id
 * @property int $study_program_id
 * @property string $name
 * @property string $semester
 * @property CarbonImmutable $start_date
 * @property CarbonImmutable $end_date
 * @property PeriodStatus $status
 */
final class AcademicPeriod extends Model
{
    protected $table = 'academic_periods';

    protected $fillable = ['study_program_id', 'name', 'semester', 'start_date', 'end_date', 'status'];

    protected $attributes = ['status' => 'draft'];

    protected function casts(): array
    {
        return [
            'study_program_id' => 'integer',
            'start_date' => 'immutable_date',
            'end_date' => 'immutable_date',
            'status' => PeriodStatus::class,
        ];
    }

    /** @return BelongsTo<StudyProgram, $this> */
    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class);
    }
}
