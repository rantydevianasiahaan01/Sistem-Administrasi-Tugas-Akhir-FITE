<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Documents\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Configuration\RequiredDocument;
use App\Contracts\Modul1\Files\FileRule;
use App\Contracts\Modul1\Files\FileStorageService;
use App\Contracts\Modul1\Files\FileStoreRequest;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Models\User;
use App\Modules\Modul1\Contracts\Workspace\RoomActor;
use App\Modules\Modul1\Features\Documents\Models\DocumentSubmission;
use App\Modules\Modul1\Features\Documents\Models\SimilarityCheck;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Turnitin & GenAI (FR-M05-04, Route API §9): anggota mengunggah persentase 0–100 + dua bukti untuk dokumen berbatas;
 * nilai di atas batas tetap tersimpan dengan peringatan. Koordinator TA memvalidasi Lolos/Tidak lolos (catatan wajib);
 * pembimbing hanya melihat (validasi PBB ditolak). Setelah Tidak lolos, kelompok mengunggah ulang.
 */
final class SimilarityService
{
    public function __construct(
        private readonly DocumentService $documents,
        private readonly FileStorageService $files,
        private readonly NotificationService $notifications,
    ) {}

    public static function proofRule(): FileRule
    {
        return new FileRule(['pdf', 'jpg', 'jpeg', 'png'], 10);
    }

    public function submit(RoomActor $actor, int $submissionId, ?string $turnitin, ?UploadedFile $turnitinProof, ?string $genai, ?UploadedFile $genaiProof): SimilarityCheck
    {
        if (! $actor->roomOpen()) {
            throw RuleViolationException::because([new Reason('supervisors_not_published', 'Pembimbing belum dipublikasikan.')]);
        }
        if (! $actor->isStudent()) {
            throw RuleViolationException::because([new Reason('not_member', 'Hanya anggota kelompok yang mengunggah hasil Turnitin & GenAI.')]);
        }
        $sub = DocumentSubmission::query()->where('ta_group_id', $actor->group->id)->find($submissionId)
            ?? throw ValidationException::withMessages(['document_submission_id' => 'Pilih dokumen kelompok yang sudah diunggah.']);
        $stageId = $this->stageOf($actor, $sub);
        $doc = $this->documents->requiredDocument($actor->group->id, $stageId, $sub->required_document_id);
        if ($doc->turnitinLimit === null && $doc->genaiLimit === null) {
            throw ValidationException::withMessages(['document_submission_id' => 'Dokumen ini tidak memerlukan pemeriksaan Turnitin & GenAI.']);
        }
        $existing = SimilarityCheck::query()->where('document_submission_id', $sub->id)->first();
        if ($existing !== null && $existing->status !== 'failed') {
            throw RuleViolationException::because([new Reason('similarity_exists', 'Hasil untuk dokumen ini sudah diunggah dan menunggu atau sudah Lolos validasi.')]);
        }

        $errors = [];
        $t = $this->percent($turnitin);
        $g = $this->percent($genai);
        if ($t === null) {
            $errors['turnitin_percent'] = 'Isi persentase Turnitin 0–100.';
        }
        if ($g === null) {
            $errors['genai_percent'] = 'Isi persentase GenAI 0–100.';
        }
        foreach (['turnitin_proof' => $turnitinProof, 'genai_proof' => $genaiProof] as $k => $f) {
            if ($f === null) {
                $errors[$k] = 'Bukti wajib dilampirkan.';
            } else {
                try {
                    $this->files->validate($f, self::proofRule());
                } catch (ValidationException $e) {
                    $errors[$k] = collect($e->errors())->flatten()->first();
                }
            }
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return DB::transaction(function () use ($actor, $sub, $stageId, $t, $g, $turnitinProof, $genaiProof, $existing, $doc) {
            $store = fn (UploadedFile $f, string $kind) => $this->files->store($f, new FileStoreRequest(uploadedBy: $actor->userId,
                kind: $kind, rule: self::proofRule(), groupId: $actor->group->id, stageId: $stageId, ownerUserId: $actor->userId))->id;
            $history = $existing?->validation_history ?? [];
            $history[] = ['event' => $existing ? 'resubmitted' : 'submitted', 'by' => $actor->userId, 'at' => now()->toIso8601String(), 'note' => null];
            $check = $existing ?? new SimilarityCheck(['ta_group_id' => $actor->group->id, 'study_program_id' => $actor->group->studyProgramId,
                'stage_id' => $stageId, 'document_submission_id' => $sub->id]);
            $check->forceFill([
                'turnitin_percent' => $t, 'turnitin_proof_file_id' => $store($turnitinProof, 'Turnitin'),
                'genai_percent' => $g, 'genai_proof_file_id' => $store($genaiProof, 'GenAI'),
                'status' => 'pending', 'turnitin_passed' => null, 'genai_passed' => null, 'validated_by' => null, 'validated_at' => null,
                'note' => null, 'validation_history' => $history,
            ])->save();

            $coordinators = User::query()->where('account_type', 'coordinator')->where('is_active', true)
                ->where('study_program_id', $actor->group->studyProgramId)->pluck('id')->map(fn ($v) => (int) $v)->all();
            $body = "{$doc->name} · Turnitin {$t}% · GenAI {$g}%";
            $this->notifications->notifyMany($coordinators, new NotificationData(type: 'similarity_submitted',
                title: "Turnitin & GenAI {$actor->group->name} perlu validasi", body: $body, routeName: 'm1.validasi-dokumen.index', groupId: $actor->group->id));
            $this->notifications->notifyGroup($actor->group->id, [GroupRole::PrimarySupervisor, GroupRole::SecondarySupervisor],
                $this->note($actor, 'similarity_submitted', "Hasil Turnitin & GenAI {$actor->group->name} diunggah", $body.' (untuk diketahui)'));

            return $check;
        });
    }

    public function validate(RoomActor $actor, SimilarityCheck $check, string $result, string $note): void
    {
        abort_unless($check->ta_group_id === $actor->group->id, 404);
        if (! $actor->isCoordinator()) {
            throw RuleViolationException::because([new Reason('not_coordinator', 'Hanya Koordinator TA yang memvalidasi Turnitin & GenAI.')]);
        }
        if (! in_array($result, ['pass', 'fail'], true)) {
            throw ValidationException::withMessages(['result' => 'Pilih Lolos atau Tidak lolos.']);
        }
        if ($result === 'fail' && trim($note) === '') {
            throw ValidationException::withMessages(['note' => 'Catatan wajib diisi untuk hasil Tidak lolos.']);
        }
        if ($check->status !== 'pending') {
            throw RuleViolationException::because([new Reason('not_pending', 'Hasil ini tidak sedang menunggu validasi.')]);
        }
        $doc = $this->limitsFor($check);
        $history = $check->validation_history ?? [];
        $history[] = ['event' => $result === 'pass' ? 'passed' : 'failed', 'by' => $actor->userId, 'at' => now()->toIso8601String(), 'note' => trim($note) ?: null];
        $check->forceFill([
            'status' => $result === 'pass' ? 'passed' : 'failed',
            'turnitin_passed' => $doc?->turnitinLimit === null || (float) $check->turnitin_percent <= $doc->turnitinLimit,
            'genai_passed' => $doc?->genaiLimit === null || (float) $check->genai_percent <= $doc->genaiLimit,
            'validated_by' => $actor->userId, 'validator_account_type' => 'coordinator', 'validated_at' => now(),
            'note' => trim($note) ?: null, 'validation_history' => $history,
        ])->save();

        $this->notifications->notifyGroup($actor->group->id, [GroupRole::Member, GroupRole::PrimarySupervisor, GroupRole::SecondarySupervisor],
            $this->note($actor, 'similarity_validated', 'Turnitin & GenAI '.($result === 'pass' ? 'Lolos' : 'Tidak lolos'),
                $result === 'pass' ? 'Divalidasi Koordinator TA.' : trim($note)));
    }

    public function limitsFor(SimilarityCheck $check): ?RequiredDocument
    {
        $sub = DocumentSubmission::query()->find($check->document_submission_id);
        try {
            return $sub ? $this->documents->requiredDocument($check->ta_group_id, $check->stage_id, $sub->required_document_id) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function pendingFor(RoomActor $actor): int
    {
        $q = SimilarityCheck::query()->where('ta_group_id', $actor->group->id);

        return match (true) {
            $actor->isStudent() => (clone $q)->where('status', 'failed')->count(),
            $actor->isCoordinator() => (clone $q)->where('status', 'pending')->count(),
            default => 0,
        };
    }

    private function stageOf(RoomActor $actor, DocumentSubmission $sub): int
    {
        return (int) DB::table('required_documents')->where('id', $sub->required_document_id)->value('stage_id');
    }

    private function percent(?string $v): ?float
    {
        $v = str_replace(',', '.', trim((string) $v));
        if ($v === '' || ! is_numeric($v)) {
            return null;
        }
        $f = round((float) $v, 2);

        return $f >= 0 && $f <= 100 ? $f : null;
    }

    private function note(RoomActor $actor, string $type, string $title, string $body): NotificationData
    {
        return new NotificationData(type: $type, title: $title, body: $body, routeName: 'm1.groups.documents',
            routeParams: ['group' => $actor->group->id], groupId: $actor->group->id);
    }
}
