<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Documents\Models;

use App\Shared\Casts\EncryptedText;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * Hasil Turnitin & GenAI per dokumen (similarity_checks, FR-M05-04). Divalidasi Koordinator TA
 * (CHECK validator_account_type = coordinator): pending → passed / failed (catatan wajib) → unggah ulang → pending.
 *
 * @property int $id
 * @property int $ta_group_id
 * @property int $study_program_id
 * @property int $stage_id
 * @property int $document_submission_id
 * @property string $turnitin_percent
 * @property int $turnitin_proof_file_id
 * @property string $genai_percent
 * @property int $genai_proof_file_id
 * @property string $status pending|passed|failed
 * @property bool|null $turnitin_passed
 * @property bool|null $genai_passed
 * @property int|null $validated_by
 * @property CarbonImmutable|null $validated_at
 * @property string|null $note
 * @property array<int, array<string, mixed>>|null $validation_history
 */
final class SimilarityCheck extends Model
{
    protected $table = 'similarity_checks';

    protected $fillable = ['ta_group_id', 'study_program_id', 'stage_id', 'document_submission_id', 'turnitin_percent', 'turnitin_proof_file_id',
        'genai_percent', 'genai_proof_file_id', 'status', 'turnitin_passed', 'genai_passed', 'validated_by', 'validated_at', 'note', 'validation_history'];

    protected function casts(): array
    {
        return ['note' => EncryptedText::class,
            'validated_at' => 'immutable_datetime', 'validation_history' => 'array',
            'turnitin_passed' => 'boolean', 'genai_passed' => 'boolean',
        ];
    }
}
