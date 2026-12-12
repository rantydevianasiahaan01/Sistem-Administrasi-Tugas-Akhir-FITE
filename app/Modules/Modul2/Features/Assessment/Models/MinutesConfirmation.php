<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Models;

use App\Modules\Modul2\Features\Assessment\Data\MinutesConfirmerRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Konfirmasi berita acara oleh Pembimbing 2 dan penguji (F08.6). Tabel: minutes_confirmations (ERD Modul 2 v2.1). */
final class MinutesConfirmation extends Model
{
    protected $table = 'minutes_confirmations';

    protected $fillable = ['minutes_submission_id', 'lecturer_id', 'lecturer_role', 'confirmed_at'];

    protected function casts(): array
    {
        return [
            'minutes_submission_id' => 'integer',
            'lecturer_id' => 'integer',
            'lecturer_role' => MinutesConfirmerRole::class,
            'confirmed_at' => 'datetime',
        ];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(MinutesSubmission::class, 'minutes_submission_id');
    }
}
