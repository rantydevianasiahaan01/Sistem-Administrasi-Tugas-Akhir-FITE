<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Guidance\Models;

use App\Shared\Casts\EncryptedText;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * MoM per sesi bimbingan (minutes_of_meetings, FR-M04-02/-03). Validasi berjenjang (prototipe v6, langkah 9):
 * pending → pending_coordinator (disetujui Pembimbing 1) → approved (divalidasi Koordinator TA, terkunci);
 * pending / pending_coordinator → returned (dikembalikan) → pending; approved → cancelled oleh Koordinator dengan alasan. Satu MoM per jadwal (UNIQUE guidance_schedule_id).
 *
 * @property int $id
 * @property int $ta_group_id
 * @property int $guidance_schedule_id
 * @property int $week_number
 * @property int $sequence_number
 * @property CarbonImmutable $meeting_date
 * @property string $start_time
 * @property string $end_time
 * @property string $place_mode
 * @property int $file_id
 * @property string $status
 * @property int $submitted_by
 * @property int|null $approved_by
 * @property CarbonImmutable|null $approved_at
 * @property int|null $validated_by
 * @property CarbonImmutable|null $validated_at
 * @property bool $returned_by_coordinator
 * @property string|null $return_note
 * @property int|null $cancelled_by
 * @property string|null $cancel_reason
 * @property CarbonImmutable|null $updated_at
 */
final class MeetingMinute extends Model
{
    protected $table = 'minutes_of_meetings';

    protected $fillable = ['ta_group_id', 'guidance_schedule_id', 'week_number', 'sequence_number', 'meeting_date', 'start_time', 'end_time', 'place_mode', 'file_id', 'status', 'submitted_by', 'approved_by', 'approved_at', 'validated_by', 'validated_at', 'returned_by_coordinator', 'return_note', 'cancelled_by', 'cancel_reason'];

    protected $attributes = ['status' => 'pending'];

    protected function casts(): array
    {
        return ['return_note' => EncryptedText::class, 'cancel_reason' => EncryptedText::class,
            'meeting_date' => 'immutable_date',
            'approved_at' => 'immutable_datetime',
            'validated_at' => 'immutable_datetime',
            'returned_by_coordinator' => 'boolean',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /** @return HasMany<MomAttendance, $this> */
    public function attendances(): HasMany
    {
        return $this->hasMany(MomAttendance::class, 'mom_id');
    }

    /** @return HasMany<MomFeedback, $this> */
    public function feedbacks(): HasMany
    {
        return $this->hasMany(MomFeedback::class, 'mom_id')->orderBy('id');
    }

    /** @return HasMany<ActionItem, $this> */
    public function actionItems(): HasMany
    {
        return $this->hasMany(ActionItem::class, 'mom_id')->orderBy('id');
    }

    /** @return BelongsTo<GuidanceSchedule, $this> */
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(GuidanceSchedule::class, 'guidance_schedule_id');
    }

    /** Kode tampilan "#mm-ss" (minggu-sekuens), mis. #02-03. */
    public function code(): string
    {
        return sprintf('#%02d-%02d', $this->week_number, $this->sequence_number);
    }
}
