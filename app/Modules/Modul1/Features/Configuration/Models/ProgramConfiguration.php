<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Models;

use Illuminate\Database\Eloquent\Model;

/** Model privat fitur Configuration (R2). Tabel: program_configurations (ERD v1.8.1 Part 2). */
final class ProgramConfiguration extends Model
{
    protected $table = 'program_configurations';

    protected $fillable = ['study_program_id', 'academic_period_id', 'parameters', 'version'];

    protected function casts(): array
    {
        return ['parameters' => 'array', 'version' => 'integer'];
    }
}
