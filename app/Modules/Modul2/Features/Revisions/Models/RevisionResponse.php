<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Revisions\Models;

use App\Modules\Modul2\Features\Assessment\Models\FeedbackSheet;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Tanggapan mahasiswa atas satu lembar masukan (F09.2). Tabel: revision_responses (ERD Modul 2 v2.1). */
final class RevisionResponse extends Model
{
    protected $table = 'revision_responses';

    protected $fillable = ['revision_submission_id', 'feedback_sheet_id', 'response'];

    protected function casts(): array
    {
        return [
            'revision_submission_id' => 'integer',
            'feedback_sheet_id' => 'integer',
        ];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(RevisionSubmission::class, 'revision_submission_id');
    }

    public function feedbackSheet(): BelongsTo
    {
        return $this->belongsTo(FeedbackSheet::class, 'feedback_sheet_id');
    }
}
