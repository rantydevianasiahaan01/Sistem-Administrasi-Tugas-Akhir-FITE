<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Titles\Models;

use App\Models\User;
use App\Modules\Modul1\Features\Titles\Data\ProposalStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Usulan judul kelompok (title_proposals, FR-M03-03/-04). Satu usulan aktif per kelompok.
 *
 * @property int $id
 * @property int $ta_group_id
 * @property string $title
 * @property string $description
 * @property string $field
 * @property int|null $short_proposal_file_id
 * @property ProposalStatus $status
 * @property int $submitted_by
 * @property CarbonImmutable $submitted_at
 * @property int|null $selected_by
 * @property CarbonImmutable|null $selected_at
 * @property string|null $rejection_reason
 * @property int|null $validated_by
 * @property CarbonImmutable|null $validated_at
 * @property string|null $validation_note
 */
final class TitleProposal extends Model
{
    protected $table = 'title_proposals';

    protected $fillable = ['ta_group_id', 'title', 'description', 'field', 'short_proposal_file_id', 'topic_id', 'status', 'submitted_by', 'submitted_at'];

    protected $attributes = ['status' => 'pending_lecturer'];

    protected function casts(): array
    {
        return [
            'ta_group_id' => 'integer',
            'topic_id' => 'integer',
            'short_proposal_file_id' => 'integer',
            'status' => ProposalStatus::class,
            'submitted_by' => 'integer',
            'selected_by' => 'integer',
            'validated_by' => 'integer',
            'submitted_at' => 'immutable_datetime',
            'selected_at' => 'immutable_datetime',
            'validated_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    /** @return BelongsTo<User, $this> */
    public function selector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'selected_by');
    }

    /** Topik dosen yang diambil (null = judul usulan kelompok sendiri). @return BelongsTo<Topic, $this> */
    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    /** @return BelongsTo<User, $this> */
    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }
}
