<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Documents\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Pengumpulan dokumen wajib tahap (document_submissions, FR-M05-01). Satu baris per item
 * (per_group: student_id NULL; per_student: satu per anggota). not_uploaded → pending_review → approved / revision_needed.
 *
 * @property int $id
 * @property int $ta_group_id
 * @property int $required_document_id
 * @property int|null $student_id
 * @property int|null $file_id
 * @property string $status
 * @property CarbonImmutable|null $updated_at
 */
final class DocumentSubmission extends Model
{
    protected $table = 'document_submissions';

    protected $fillable = ['ta_group_id', 'required_document_id', 'student_id', 'file_id', 'status'];

    protected function casts(): array
    {
        return ['updated_at' => 'immutable_datetime'];
    }

    /** @return HasMany<DocumentReview, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(DocumentReview::class, 'document_submission_id')->orderBy('reviewed_at');
    }

    /** @return HasOne<SimilarityCheck, $this> */
    public function similarity(): HasOne
    {
        return $this->hasOne(SimilarityCheck::class, 'document_submission_id');
    }
}
