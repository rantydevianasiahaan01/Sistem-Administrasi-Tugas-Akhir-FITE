<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Guidance\Models;

use App\Shared\Casts\EncryptedText;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * Formulir bimbingan per fase per mahasiswa (guidance_forms, FR-M04-07). pending → approved / revision_requested → pending.
 * Divalidasi Koordinator TA (bukan pembimbing).
 *
 * @property int $id
 * @property int $ta_group_id
 * @property int|null $student_id
 * @property string $phase ta_1|ta_2
 * @property int $file_id
 * @property string $status
 * @property int|null $validated_by
 * @property CarbonImmutable|null $validated_at
 * @property string|null $revision_note
 * @property CarbonImmutable|null $updated_at
 */
final class GuidanceForm extends Model
{
    protected $table = 'guidance_forms';

    protected $fillable = ['ta_group_id', 'student_id', 'phase', 'file_id', 'status', 'validated_by', 'validated_at', 'revision_note'];

    protected $attributes = ['status' => 'pending'];

    protected function casts(): array
    {
        return ['revision_note' => EncryptedText::class, 'validated_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime'];
    }

    public static function phaseLabel(string $phase): string
    {
        return $phase === 'ta_2' ? 'TA-II' : 'TA-I';
    }
}
