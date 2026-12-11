<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Documents\Models;

use App\Models\User;
use App\Shared\Casts\EncryptedText;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Review pembimbing atas satu pengumpulan (document_reviews; FR-M05-03). Komentar wajib untuk
 * `revision_needed` (CHECK document_reviews_comment_required_check).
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
    protected $table = 'document_reviews';

    public $timestamps = false;

    protected $fillable = ['document_submission_id', 'reviewer_id', 'decision', 'comment', 'reviewed_at', 'level'];

    protected function casts(): array
    {
        return ['document_submission_id' => 'integer', 'reviewer_id' => 'integer', 'reviewed_at' => 'immutable_datetime', 'comment' => EncryptedText::class];
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
