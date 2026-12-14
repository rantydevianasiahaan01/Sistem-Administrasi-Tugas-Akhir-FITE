<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Models;

use Illuminate\Database\Eloquent\Model;

/** Model privat fitur Configuration (R2). Tabel: stage_approval_steps (ERD v1.8.1 Part 2). */
final class StageApprovalStep extends Model
{
    protected $table = 'stage_approval_steps';

    protected $fillable = ['stage_id', 'step_order', 'approver_role'];

    protected function casts(): array
    {
        return ['step_order' => 'integer'];
    }
}
