<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Riwayat pembukaan kunci nilai oleh Koordinator (F08.5). Tabel: score_unlocks (ERD Modul 2 v2.1). */
final class ScoreUnlock extends Model
{
    protected $table = 'score_unlocks';

    protected $fillable = ['score_sheet_id', 'unlocked_by', 'reason', 'unlocked_at'];

    protected function casts(): array
    {
        return [
            'score_sheet_id' => 'integer',
            'unlocked_by' => 'integer',
            'unlocked_at' => 'datetime',
        ];
    }

    public function sheet(): BelongsTo
    {
        return $this->belongsTo(ScoreSheet::class, 'score_sheet_id');
    }
}
