<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Revisions\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Satu versi dokumen revisi mahasiswa (F09.2). Tabel: revision_submissions (ERD Modul 2 v2.1). */
final class RevisionSubmission extends Model
{
    protected $table = 'revision_submissions';

    protected $fillable = ['revision_id', 'version', 'file_id', 'note', 'submitted_by', 'submitted_at'];

    protected function casts(): array
    {
        return [
            'revision_id' => 'integer',
            'version' => 'integer',
            'file_id' => 'integer',
            'submitted_by' => 'integer',
            'submitted_at' => 'datetime',
        ];
    }

    public function revision(): BelongsTo
    {
        return $this->belongsTo(Revision::class, 'revision_id');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(RevisionResponse::class, 'revision_submission_id');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(RevisionApproval::class, 'revision_submission_id');
    }
}
