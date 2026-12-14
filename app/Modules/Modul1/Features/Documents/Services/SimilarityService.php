<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Documents\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Files\FileRule;
use App\Contracts\Modul1\Files\FileStorageService;
use App\Contracts\Modul1\Files\FileStoreRequest;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\Documents\Models\DocumentSubmission;
use App\Modules\Modul1\Features\Documents\Models\SimilarityCheck;
use App\Shared\Validation\ValidUploadedFile;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Hasil Turnitin & GenAI + validasi Koordinator (FR-M05-04; Route API v3 §9).
 *
 * - Anggota mengirim persentase (0–100) + bukti untuk pengumpulan yang sudah diunggah dan dokumen
 *   wajibnya punya batas Turnitin atau GenAI (selain itu 422). Satu hasil per dokumen: 409, kecuali
 *   hasil sebelumnya ditolak Koordinator (boleh kirim ulang; riwayat dicatat).
 * - Di atas batas tetap tersimpan dengan peringatan `exceeds_limit` (AC3); pembimbing diberi notifikasi
 *   (`supervisor_notified_at`). Koordinator prodi selalu diberi notifikasi untuk validasi.
 * - Validasi: hanya Koordinator TA prodi kelompok (PBB = 403; juga FK komposit `validator_account_type`),
 *   hanya saat `pending` (409), catatan wajib untuk `fail` (422). Anggota diberi notifikasi.
 */
final class SimilarityService
{
    public const PROOF_MAX_MB = 5;

    public function __construct(
        private readonly RequiredDocumentLookup $required,
        private readonly DocumentsGate $access,
        private readonly FileStorageService $files,
        private readonly NotificationService $notifications,
    ) {}

    public static function proofRule(): FileRule
    {
        return new FileRule(['pdf', 'png', 'jpg', 'jpeg'], self::PROOF_MAX_MB);
    }

    /** @return Collection<int, SimilarityCheck> */
    public function forGroup(int $groupId): Collection
    {
        return SimilarityCheck::query()->where('ta_group_id', $groupId)->orderBy('id')->get();
    }

    /**
     * @param  array{document_submission_id: int, turnitin_percent: mixed, genai_percent: mixed}  $input
     */
    public function submit(GroupSummary $group, User $actor, array $input, ?UploadedFile $turnitinProof, ?UploadedFile $genaiProof): SimilarityCheck
    {
        $this->access->authorize($this->access->isMember($group->id, $actor->id), 'mengirim hasil similarity (khusus anggota)');
        $data = Validator::make([...$input, 'turnitin_proof' => $turnitinProof, 'genai_proof' => $genaiProof], [
            'document_submission_id' => ['required', 'integer'],
            'turnitin_percent' => ['required', 'numeric', 'between:0,100'],
            'genai_percent' => ['required', 'numeric', 'between:0,100'],
            'turnitin_proof' => ['required', new ValidUploadedFile(self::proofRule())],
            'genai_proof' => ['required', new ValidUploadedFile(self::proofRule())],
        ], [], [
            'turnitin_percent' => 'persentase Turnitin', 'genai_percent' => 'persentase GenAI',
            'turnitin_proof' => 'bukti Turnitin', 'genai_proof' => 'bukti GenAI',
        ])->validate();

        $submission = DocumentSubmission::query()->whereKey($data['document_submission_id'])->where('ta_group_id', $group->id)->first()
            ?? throw ResourceNotFoundException::for('Pengumpulan dokumen', (int) $data['document_submission_id']);
        $doc = $this->required->find($group->id, $submission->required_document_id);
        if ($doc === null || ($doc->turnitinLimit === null && $doc->genaiLimit === null)) {
            throw ValidationException::withMessages(['document_submission_id' => 'Dokumen ini tidak memerlukan cek Turnitin/GenAI.']);
        }
        if ($submission->file_id === null) {
            throw RuleViolationException::because([new Reason('document_not_uploaded', 'Unggah dokumennya lebih dulu.')], 'Dokumen belum diunggah.');
        }

        $turnitin = round((float) $data['turnitin_percent'], 2);
        $genai = round((float) $data['genai_percent'], 2);
        $turnitinPassed = $doc->turnitinLimit === null ? null : $turnitin <= $doc->turnitinLimit;
        $genaiPassed = $doc->genaiLimit === null ? null : $genai <= $doc->genaiLimit;

        $check = DB::transaction(function () use ($group, $actor, $submission, $doc, $turnitin, $genai, $turnitinPassed, $genaiPassed, $turnitinProof, $genaiProof) {
            DocumentSubmission::query()->lockForUpdate()->findOrFail($submission->id);
            $existing = SimilarityCheck::query()->where('document_submission_id', $submission->id)->lockForUpdate()->first();
            if ($existing !== null && $existing->status !== 'failed') {
                throw RuleViolationException::because([new Reason('similarity_exists', 'Hasil untuk dokumen ini sudah dikirim (status: '.$existing->status.').')], 'Satu hasil per dokumen.');
            }

            $store = fn (UploadedFile $f, string $kind) => $this->files->store($f, new FileStoreRequest(
                uploadedBy: $actor->id, kind: $kind, rule: self::proofRule(), groupId: $group->id, stageId: $doc->stageId, ownerUserId: $actor->id,
            ))->id;

            $check = $existing ?? new SimilarityCheck;
            $history = $check->validation_history ?? [];
            $history[] = ['event' => $existing ? 'resubmitted' : 'submitted', 'by' => $actor->id, 'turnitin_percent' => $turnitin, 'genai_percent' => $genai, 'at' => now()->toIso8601String()];
            $check->forceFill([
                'ta_group_id' => $group->id, 'study_program_id' => $group->studyProgramId, 'stage_id' => $doc->stageId,
                'document_submission_id' => $submission->id,
                'turnitin_percent' => $turnitin, 'turnitin_proof_file_id' => $store($turnitinProof, 'bukti_turnitin'),
                'genai_percent' => $genai, 'genai_proof_file_id' => $store($genaiProof, 'bukti_genai'),
                'turnitin_passed' => $turnitinPassed, 'genai_passed' => $genaiPassed,
                'status' => 'pending', 'validated_by' => null, 'validated_at' => null, 'note' => null,
                'validation_history' => $history,
                'supervisor_notified_at' => ($turnitinPassed === false || $genaiPassed === false) ? now() : null,
            ])->save();

            return $check;
        });

        $coordinators = User::query()->where('account_type', AccountType::Coordinator)->where('study_program_id', $group->studyProgramId)
            ->where('is_active', true)->pluck('id')->map(fn ($id) => (int) $id)->all();
        $this->notifications->notifyMany($coordinators, new NotificationData(
            type: 'm1.similarity_submitted',
            title: "Hasil similarity menunggu validasi: {$group->name}",
            body: "{$doc->name}: Turnitin {$turnitin}%, GenAI {$genai}%".($check->exceedsLimit() ? ' (melewati batas).' : '.'),
            routeName: 'm1.groups.similarity', routeParams: ['group' => $group->id], groupId: $group->id,
            dedupeKey: "m1.similarity_submitted:{$check->id}:".count($check->validation_history ?? []),
        ));
        if ($check->exceedsLimit()) {
            $this->notifications->notifyGroup($group->id, [GroupRole::PrimarySupervisor, GroupRole::SecondarySupervisor], new NotificationData(
                type: 'm1.similarity_exceeds',
                title: "Similarity melewati batas: {$group->name}",
                body: "{$doc->name}: Turnitin {$turnitin}% (batas ".($doc->turnitinLimit ?? '-')."%), GenAI {$genai}% (batas ".($doc->genaiLimit ?? '-').'%).',
                routeName: 'm1.groups.similarity', routeParams: ['group' => $group->id], groupId: $group->id,
                dedupeKey: "m1.similarity_exceeds:{$check->id}:".count($check->validation_history ?? []),
            ));
        }

        return $check;
    }

    /** AC1, AC4: validasi Koordinator. */
    public function validate(SimilarityCheck $check, User $actor, string $result, ?string $note): SimilarityCheck
    {
        $this->access->authorize($actor->isCoordinatorOf($check->study_program_id), 'memvalidasi hasil similarity (khusus Koordinator TA prodi)');
        $note = $note !== null ? trim($note) : null;
        Validator::make(['result' => $result, 'note' => $note], [
            'result' => ['required', Rule::in(['pass', 'fail'])],
            'note' => ['nullable', 'string', 'max:2000', 'required_if:result,fail'],
        ], ['note.required_if' => 'Catatan wajib diisi bila hasil ditolak.'])->validate();

        $updated = DB::transaction(function () use ($check, $actor, $result, $note) {
            $locked = SimilarityCheck::query()->lockForUpdate()->findOrFail($check->id);
            if ($locked->status !== 'pending') {
                throw RuleViolationException::because([new Reason('not_pending', 'Status saat ini: '.$locked->status.'.')], 'Hasil ini sudah divalidasi.');
            }
            $history = $locked->validation_history ?? [];
            $history[] = ['event' => 'validated', 'result' => $result, 'note' => $note ?: null, 'by' => $actor->id, 'by_name' => $actor->name, 'at' => now()->toIso8601String()];
            $locked->forceFill([
                'status' => $result === 'pass' ? 'passed' : 'failed',
                'validated_by' => $actor->id, 'validated_at' => now(), 'note' => $note ?: null,
                'validation_history' => $history,
            ])->save();

            return $locked;
        });

        $this->notifications->notifyGroup($updated->ta_group_id, [GroupRole::Member], new NotificationData(
            type: 'm1.similarity_validated',
            title: $result === 'pass' ? 'Hasil similarity diterima' : 'Hasil similarity ditolak',
            body: $result === 'pass' ? 'Koordinator TA menerima hasil Turnitin/GenAI.' : 'Koordinator TA menolak hasil Turnitin/GenAI: '.$note,
            routeName: 'm1.groups.similarity', routeParams: ['group' => $updated->ta_group_id], groupId: $updated->ta_group_id,
            dedupeKey: "m1.similarity_validated:{$updated->id}:".count($updated->validation_history ?? []),
        ));

        return $updated;
    }
}
