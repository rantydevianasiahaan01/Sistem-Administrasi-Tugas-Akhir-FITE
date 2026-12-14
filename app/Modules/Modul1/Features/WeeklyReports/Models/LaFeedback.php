<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\WeeklyReports\Models;

use App\Shared\Casts\EncryptedText;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * Feedback Koordinator atas LA (la_feedbacks, FR-M04-13). Isi disanitasi lalu dienkripsi AES-256 (cast `encrypted`,
 * APP_KEY) dan hanya didekripsi untuk yang berhak melihat LA. Tanpa fitur balasan.
 *
 * @property int $id
 * @property int $weekly_activity_report_id
 * @property int $coordinator_id
 * @property string $type evaluation|direction|progress_note
 * @property string $content
 * @property CarbonImmutable|null $created_at
 */
final class LaFeedback extends Model
{
    public const TYPES = ['evaluation' => 'Evaluasi', 'direction' => 'Arahan', 'progress_note' => 'Catatan Perkembangan'];

    protected $table = 'la_feedbacks';

    protected $fillable = ['weekly_activity_report_id', 'coordinator_id', 'type', 'content'];

    protected function casts(): array
    {
        return ['content' => EncryptedText::class, 'created_at' => 'immutable_datetime'];
    }
}
