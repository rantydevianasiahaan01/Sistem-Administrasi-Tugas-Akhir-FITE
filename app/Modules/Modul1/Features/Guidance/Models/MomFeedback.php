<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Guidance\Models;

use App\Shared\Casts\EncryptedText;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * Feedback Koordinator TA atas MoM saat atau setelah validasi (mom_feedbacks, prototipe v6 langkah 9).
 * Isi disanitasi lalu dienkripsi; terlihat oleh anggota kelompok dan pembimbing. Tanpa fitur balasan.
 *
 * @property int $id
 * @property int $mom_id
 * @property int $coordinator_id
 * @property string $type evaluation|direction|progress_note
 * @property string $content
 * @property CarbonImmutable|null $created_at
 */
final class MomFeedback extends Model
{
    public const TYPES = ['evaluation' => 'Evaluasi', 'direction' => 'Arahan', 'progress_note' => 'Catatan Perkembangan'];

    protected $table = 'mom_feedbacks';

    protected $fillable = ['mom_id', 'coordinator_id', 'type', 'content'];

    protected function casts(): array
    {
        return ['content' => EncryptedText::class, 'created_at' => 'immutable_datetime'];
    }
}
