<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Model privat fitur Configuration (R2). Tabel: stages (ERD v1.8.1 Part 2). */
final class Stage extends Model
{
    protected $table = 'stages';

    protected $fillable = ['study_program_id', 'academic_period_id', 'name', 'order', 'phase', 'mode', 'is_active', 'parent_stage_id', 'min_mom', 'min_la', 'prerequisite'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'order' => 'integer', 'parent_stage_id' => 'integer', 'min_mom' => 'integer', 'min_la' => 'integer'];
    }

    /** @return HasMany<StageApprovalStep, $this> */
    public function approvalSteps(): HasMany
    {
        return $this->hasMany(StageApprovalStep::class)->orderBy('step_order');
    }

    /** @return HasMany<RequiredDocument, $this> */
    public function requiredDocuments(): HasMany
    {
        return $this->hasMany(RequiredDocument::class);
    }
}
