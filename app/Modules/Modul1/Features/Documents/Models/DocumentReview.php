<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Documents\Models;

use App\Shared\Casts\EncryptedText;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * Review pembimbing atas dokumen (document_reviews, FR-M05-03). Komentar wajib untuk revision_needed.
 *
 * @property int $id
 * @property int $document_submission_id
 * @property int $reviewer_id
 * @property string $decision approved|revision_needed
 * @property string|null $comment
 * @property CarbonImmutable $reviewed_at
 */
final class DocumentReview extends Model
{
    public $timestamps = false;

    protected $table = 'document_reviews';

    protected $fillable = ['document_submission_id', 'reviewer_id', 'decision', 'comment', 'reviewed_at'];

    protected function casts(): array
    {
        return ['comment' => EncryptedText::class, 'reviewed_at' => 'immutable_datetime'];
    }
}
