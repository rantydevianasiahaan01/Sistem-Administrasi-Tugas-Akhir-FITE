<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Models;

use Illuminate\Database\Eloquent\Model;

/** Model privat fitur Configuration (R2). Tabel: required_documents (ERD v1.8.1 Part 2). */
final class RequiredDocument extends Model
{
    protected $table = 'required_documents';

    protected $fillable = ['stage_id', 'name', 'allowed_formats', 'max_size_mb', 'scope', 'is_required', 'turnitin_limit', 'genai_limit', 'is_active', 'requires_coordinator_validation', 'template_file_id'];

    protected function casts(): array
    {
        return ['is_required' => 'boolean', 'is_active' => 'boolean', 'requires_coordinator_validation' => 'boolean', 'max_size_mb' => 'integer', 'turnitin_limit' => 'float', 'genai_limit' => 'float'];
    }
}
