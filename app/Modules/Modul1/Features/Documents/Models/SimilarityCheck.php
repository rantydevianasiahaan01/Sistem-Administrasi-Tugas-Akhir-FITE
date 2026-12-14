<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Documents\Models;

use App\Shared\Casts\EncryptedText;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * Hasil Turnitin & GenAI untuk satu pengumpulan (similarity_checks; FR-M05-04). Satu hasil per
 * dokumen (UNIQUE document_submission_id). Divalidasi Koordinator TA prodi kelompok: FK komposit
 * (validated_by, validator_account_type = 'coordinator', study_program_id) → users.
 *
 * @property int $id
 * @property int $ta_group_id
 * @property int $study_program_id
 * @property int $stage_id
 * @property int $document_submission_id
 * @property float $turnitin_percent
 * @property int $turnitin_proof_file_id
 * @property float $genai_percent
 * @property int $genai_proof_file_id
 * @property string $status pending|passed|failed
 * @property bool|null $turnitin_passed
 * @property bool|null $genai_passed
 * @property int|null $validated_by
 * @property CarbonImmutable|null $validated_at
 * @property string|null $note
 * @property list<array<string, mixed>>|null $validation_history
 * @property CarbonImmutable|null $supervisor_notified_at
 */
final class SimilarityCheck extends Model
{
    protected $table = 'similarity_checks';

    protected $fillable = [
        'ta_group_id', 'study_program_id', 'stage_id', 'document_submission_id',
        'turnitin_percent', 'turnitin_proof_file_id', 'genai_percent', 'genai_proof_file_id',
        'status', 'turnitin_passed', 'genai_passed', 'validated_by', 'validated_at', 'note',
        'validation_history', 'supervisor_notified_at',
    ];

    protected $attributes = ['status' => 'pending', 'validator_account_type' => 'coordinator'];

    protected function casts(): array
    {
        return [
            'ta_group_id' => 'integer', 'study_program_id' => 'integer', 'stage_id' => 'integer',
            'document_submission_id' => 'integer', 'turnitin_percent' => 'float', 'genai_percent' => 'float',
            'turnitin_proof_file_id' => 'integer', 'genai_proof_file_id' => 'integer', 'validated_by' => 'integer',
            'turnitin_passed' => 'boolean', 'genai_passed' => 'boolean', 'validated_at' => 'immutable_datetime',
            'validation_history' => 'array', 'supervisor_notified_at' => 'immutable_datetime',
            'note' => EncryptedText::class, // FR-M00-11
        ];
    }

    /** true bila salah satu persentase melewati batas dokumen wajib. */
    public function exceedsLimit(): bool
    {
        return $this->turnitin_passed === false || $this->genai_passed === false;
    }

    /** Nilai kontrak SimilarityResult::$validation: pending | pass | fail. */
    public function validationLabel(): string
    {
        return ['passed' => 'pass', 'failed' => 'fail'][$this->status] ?? 'pending';
    }
}
