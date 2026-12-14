<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Documents\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Pengumpulan satu dokumen wajib (document_submissions, ERD v1.8.1). Satu baris per kelompok per
 * dokumen wajib (per_group, `student_id` NULL) atau per anggota (per_student); UNIQUE NULLS NOT DISTINCT.
 * Status: not_uploaded → pending_review → approved | revision_needed → pending_review.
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

    protected $fillable = ['ta_group_id', 'required_document_id', 'student_id', 'file_id', 'status', 'submitted_at'];

    protected $attributes = ['status' => 'not_uploaded'];

    protected function casts(): array
    {
        return [
            'ta_group_id' => 'integer', 'required_document_id' => 'integer', 'student_id' => 'integer',
            'file_id' => 'integer', 'submitted_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime', 'created_at' => 'immutable_datetime',
        ];
    }

    /** @return HasMany<DocumentReview, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(DocumentReview::class, 'document_submission_id')->orderBy('reviewed_at')->orderBy('id');
    }

    /** @return HasOne<SimilarityCheck, $this> */
    public function similarity(): HasOne
    {
        return $this->hasOne(SimilarityCheck::class, 'document_submission_id');
    }
}
