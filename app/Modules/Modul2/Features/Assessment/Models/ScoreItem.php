<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Nilai per butir rubrik pada lembar nilai. Tabel: score_items (ERD Modul 2 v2.1). */
final class ScoreItem extends Model
{
    protected $table = 'score_items';

    protected $fillable = ['score_sheet_id', 'assessment_component_id', 'score', 'evidence'];

    protected function casts(): array
    {
        return [
            'score_sheet_id' => 'integer',
            'assessment_component_id' => 'integer',
            'score' => 'decimal:2',
        ];
    }

    public function sheet(): BelongsTo
    {
        return $this->belongsTo(ScoreSheet::class, 'score_sheet_id');
    }
}
