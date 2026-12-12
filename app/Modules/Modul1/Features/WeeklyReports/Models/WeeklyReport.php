<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\WeeklyReports\Models;

use App\Shared\Casts\EncryptedText;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * LA mingguan (weekly_activity_reports, FR-M04-12/-06/-14). Satu LA per kelompok per minggu (UNIQUE). Validasi berjenjang
 * (prototipe v6): pending → pending_coordinator (disetujui Pembimbing 1) → approved (divalidasi Koordinator TA, terkunci);
 * returned → unggah ulang; Koordinator dapat membatalkan (alasan) → unggah ulang. `is_late` bila lewat tenggat.
 *
 * @property int $id
 * @property int $ta_group_id
 * @property int $week_number
 * @property CarbonImmutable $period_start
 * @property CarbonImmutable $period_end
 * @property int $file_id
 * @property string $status
 * @property bool $is_late
 * @property int $submitted_by
 * @property CarbonImmutable $submitted_at
 * @property int|null $approved_by
 * @property CarbonImmutable|null $approved_at
 * @property string|null $return_note
 * @property int|null $cancelled_by
 * @property string|null $cancel_reason
 * @property int|null $validated_by
 * @property CarbonImmutable|null $validated_at
 * @property bool $returned_by_coordinator
 */
final class WeeklyReport extends Model
{
    protected $table = 'weekly_activity_reports';

    protected $fillable = ['ta_group_id', 'week_number', 'period_start', 'period_end', 'file_id', 'signed_file_id', 'status', 'is_late', 'submitted_by', 'submitted_at',
        'approved_by', 'approved_at', 'validated_by', 'validated_at', 'returned_by_coordinator', 'return_note', 'cancelled_by', 'cancel_reason'];

    protected function casts(): array
    {
        return ['return_note' => EncryptedText::class, 'cancel_reason' => EncryptedText::class,
            'period_start' => 'immutable_date', 'period_end' => 'immutable_date', 'is_late' => 'boolean',
            'submitted_at' => 'immutable_datetime', 'approved_at' => 'immutable_datetime', 'validated_at' => 'immutable_datetime',
            'returned_by_coordinator' => 'boolean',
        ];
    }

    /** @return HasMany<LaFeedback, $this> */
    public function feedbacks(): HasMany
    {
        return $this->hasMany(LaFeedback::class, 'weekly_activity_report_id')->orderBy('id');
    }
}
