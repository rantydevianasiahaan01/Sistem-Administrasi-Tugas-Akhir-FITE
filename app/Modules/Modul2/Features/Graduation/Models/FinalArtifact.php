<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Graduation\Models;

use App\Modules\Modul2\Features\Graduation\Data\ArtifactStatus;
use Illuminate\Database\Eloquent\Model;

/**
 * Artefak akhir per butir checklist prodi (F11.1, F11.2). Tabel: final_artifacts (ERD Modul 2 v2.0, M11).
 *
 * decision_history mencatat setiap langkah: upload, replace, submit (dikirim ke pembimbing), approve, return,
 * dan baaf_accept (diterima BAAF). Status tampilan dibaca dari status kolom dan entri terakhir riwayat.
 */
final class FinalArtifact extends Model
{
    public const ACTION_UPLOAD = 'upload';

    public const ACTION_REPLACE = 'replace';

    public const ACTION_SUBMIT = 'submit';

    public const ACTION_APPROVE = 'approve';

    public const ACTION_RETURN = 'return';

    public const ACTION_BAAF_ACCEPT = 'baaf_accept';

    protected $table = 'final_artifacts';

    protected $fillable = ['ta_group_id', 'student_id', 'required_document_id', 'file_id', 'link_url', 'round', 'status', 'note', 'reviewed_by', 'reviewed_at', 'uploaded_at', 'decision_history'];

    protected function casts(): array
    {
        return [
            'ta_group_id' => 'integer',
            'student_id' => 'integer',
            'required_document_id' => 'integer',
            'file_id' => 'integer',
            'round' => 'integer',
            'reviewed_by' => 'integer',
            'reviewed_at' => 'datetime',
            'uploaded_at' => 'datetime',
            'decision_history' => 'array',
        ];
    }

    public function lastAction(): ?string
    {
        $history = $this->decision_history ?? [];
        $last = end($history);

        return is_array($last) ? ($last['action'] ?? null) : null;
    }

    public function presentStatus(): ArtifactStatus
    {
        return match ($this->status) {
            'returned' => ArtifactStatus::NeedsFix,
            'approved' => $this->lastAction() === self::ACTION_BAAF_ACCEPT ? ArtifactStatus::AcceptedByBaaf : ArtifactStatus::AwaitingBaaf,
            default => $this->lastAction() === self::ACTION_SUBMIT ? ArtifactStatus::SupervisorReview : ArtifactStatus::Uploaded,
        };
    }

    /** Tambahkan satu entri riwayat keputusan. */
    public function record(string $action, int $by, ?string $note = null): void
    {
        $this->decision_history = [...($this->decision_history ?? []), array_filter([
            'at' => now()->toAtomString(),
            'by' => $by,
            'action' => $action,
            'round' => $this->round ?? 1,
            'note' => $note,
        ], static fn ($v): bool => $v !== null)];
    }
}
