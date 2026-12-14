<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Documents\Services;

use App\Contracts\Modul1\Common\ContractException;
use App\Contracts\Modul1\Configuration\RequiredDocument;
use App\Contracts\Modul1\Files\FileAccessService;
use App\Models\User;
use App\Modules\Modul1\Contracts\Configuration\CoordinatorValidationPolicy;
use App\Modules\Modul1\Features\Documents\Models\DocumentReview;
use App\Modules\Modul1\Features\Documents\Models\DocumentSubmission;
use App\Modules\Modul1\Features\Documents\Models\SimilarityCheck;

/** Bentuk JSON Documents (Route API v3 §9), dipakai API dan Livewire. */
final class DocumentPresenter
{
    public const STATUS_LABELS = [
        'not_uploaded' => 'Belum diunggah', 'draft' => 'Draf · belum dikirim', 'pending_review' => 'Menunggu review',
        'pending_coordinator' => 'Menunggu validasi Koordinator', 'approved' => 'Disetujui', 'revision_needed' => 'Perlu revisi',
    ];

    public const VALIDATION_LABELS = ['pending' => 'Menunggu validasi', 'passed' => 'Diterima', 'failed' => 'Ditolak'];

    public function __construct(
        private readonly FileAccessService $files,
        private readonly RequiredDocumentLookup $required,
    ) {}

    /** @return array<string, mixed> */
    public function submission(DocumentSubmission $s, User $viewer, ?RequiredDocument $doc = null, bool $withReviews = false): array
    {
        $doc ??= $this->required->find($s->ta_group_id, $s->required_document_id);
        $s->loadMissing('similarity');
        $student = $s->student_id !== null ? User::query()->find($s->student_id, ['id', 'name', 'username']) : null;
        $lastReview = $s->reviews()->with('reviewer:id,name')->get()->last();

        return [
            'id' => $s->id,
            'ta_group_id' => $s->ta_group_id,
            'required_document_id' => $s->required_document_id,
            'name' => $doc?->name ?? 'Dokumen #'.$s->required_document_id,
            'stage_id' => $doc?->stageId,
            'scope' => $doc?->scope,
            'is_required' => $doc?->isRequired,
            'allowed_formats' => $doc?->allowedFormats ?? [],
            'max_size_mb' => $doc?->maxSizeMb,
            'turnitin_limit' => $doc?->turnitinLimit,
            'genai_limit' => $doc?->genaiLimit,
            'student' => $student?->only(['id', 'name', 'username']),
            'file_id' => $s->file_id,
            'file' => $this->file($s->file_id, $viewer),
            'status' => $s->status,
            'status_label' => $s->status === 'approved' && $lastReview?->level === 'coordinator' ? 'Tervalidasi' : (self::STATUS_LABELS[$s->status] ?? $s->status),
            'needs_coordinator' => $doc !== null && app(CoordinatorValidationPolicy::class)->requiresCoordinator($doc->id),
            'updated_at' => $s->updated_at?->toIso8601String(),
            'submitted_at' => $s->submitted_at?->toIso8601String(),
            'can_withdraw' => $s->status === 'pending_review' && ($lastReview === null || ($s->submitted_at !== null && $lastReview->reviewed_at->lessThan($s->submitted_at))),
            'last_review' => $lastReview ? $this->review($lastReview) : null,
            'reviews' => $withReviews ? $s->reviews()->with('reviewer:id,name')->get()->map(fn ($r) => $this->review($r))->values()->all() : null,
            'similarity' => $s->similarity ? $this->similarity($s->similarity, $viewer, false) : null,
        ];
    }

    /** @return array<string, mixed> */
    public function review(DocumentReview $r): array
    {
        return [
            'id' => $r->id,
            'decision' => $r->decision,
            'decision_label' => self::STATUS_LABELS[$r->decision] ?? $r->decision,
            'comment' => $r->comment,
            'reviewer' => $r->reviewer?->only(['id', 'name']),
            'reviewed_at' => $r->reviewed_at->toIso8601String(),
            'level' => $r->level ?? 'supervisor',
        ];
    }

    /** @return array<string, mixed> */
    public function similarity(SimilarityCheck $c, User $viewer, bool $withDocument = true): array
    {
        $doc = $this->required->find($c->ta_group_id, DocumentSubmission::query()->whereKey($c->document_submission_id)->value('required_document_id') ?? 0);

        return [
            'id' => $c->id,
            'document_submission_id' => $c->document_submission_id,
            'document_name' => $withDocument ? ($doc?->name ?? null) : null,
            'stage_id' => $c->stage_id,
            'turnitin_percent' => $c->turnitin_percent,
            'turnitin_limit' => $doc?->turnitinLimit,
            'turnitin_passed' => $c->turnitin_passed,
            'turnitin_proof' => $this->file($c->turnitin_proof_file_id, $viewer),
            'genai_percent' => $c->genai_percent,
            'genai_limit' => $doc?->genaiLimit,
            'genai_passed' => $c->genai_passed,
            'genai_proof' => $this->file($c->genai_proof_file_id, $viewer),
            'exceeds_limit' => $c->exceedsLimit(),
            'status' => $c->status,
            'validation' => $c->validationLabel(),
            'status_label' => self::VALIDATION_LABELS[$c->status] ?? $c->status,
            'note' => $c->note,
            'validated_at' => $c->validated_at?->toIso8601String(),
            'history' => $c->validation_history ?? [],
        ];
    }

    /** @return array{id: int, original_name: ?string, size: ?int}|null */
    private function file(?int $fileId, User $viewer): ?array
    {
        if ($fileId === null) {
            return null;
        }
        try {
            $m = $this->files->metadata($fileId, $viewer->id);

            return ['id' => $m->id, 'original_name' => $m->originalName, 'size' => $m->size];
        } catch (ContractException) {
            return ['id' => $fileId, 'original_name' => null, 'size' => null];
        }
    }
}
