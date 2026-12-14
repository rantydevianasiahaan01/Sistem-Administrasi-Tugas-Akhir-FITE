<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Revisions\Models;

use App\Modules\Modul2\Features\Revisions\Data\RevisionApprovalDecision;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Keputusan setiap dosen atas versi revisi (F09.3). Tabel: revision_approvals (ERD Modul 2 v2.1). */
final class RevisionApproval extends Model
{
    protected $table = 'revision_approvals';

    protected $fillable = ['revision_submission_id', 'lecturer_id', 'lecturer_role', 'decision', 'note', 'decided_at'];

    protected function casts(): array
    {
        return [
            'revision_submission_id' => 'integer',
            'lecturer_id' => 'integer',
            'decision' => RevisionApprovalDecision::class,
            'decided_at' => 'datetime',
        ];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(RevisionSubmission::class, 'revision_submission_id');
    }
}
