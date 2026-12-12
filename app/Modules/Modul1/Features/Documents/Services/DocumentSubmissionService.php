<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Documents\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Configuration\RequiredDocument;
use App\Contracts\Modul1\Files\FileRule;
use App\Contracts\Modul1\Files\FileStorageService;
use App\Contracts\Modul1\Files\FileStoreRequest;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Contracts\Modul1\Timeline\TimelineWindowService;
use App\Models\User;
use App\Modules\Modul1\Contracts\Configuration\CoordinatorValidationPolicy;
use App\Modules\Modul1\Features\Documents\Models\DocumentReview;
use App\Modules\Modul1\Features\Documents\Models\DocumentSubmission;
use App\Shared\Validation\ValidUploadedFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Pengumpulan dokumen per tahap (FR-M05-01) dan review pembimbing (FR-M05-03); Route API v3 §9.
 *
 * - Checklist = dokumen wajib aktif tahap (ConfigurationReader); satu baris `document_submissions` per
 *   item `per_group` dan per anggota aktif untuk item `per_student` (dibuat saat checklist dibaca).
 * - Unggah: anggota aktif, kelompok sudah dipublikasikan (ruang tahap c), di jendela timeline tahap
 *   (R7 → 409; tahap tanpa kegiatan timeline dianggap terbuka), format/ukuran/MIME dari dokumen wajib
 *   (422, FR-M05-05). Unggah ulang menggantikan berkas aktif dan status kembali `pending_review`;
 *   dokumen yang sudah disetujui terkunci (409). Pembimbing diberi notifikasi.
 * - Review: Pembimbing 1/2 kelompok; hanya saat `pending_review` (409); komentar wajib untuk
 *   `revision_needed` (422). Anggota diberi notifikasi.
 * - Prototipe v6 (langkah 9–11): dari ruang kelompok, unggahan disimpan sebagai `draft` lalu dikirim anggota
 *   (`submit`) → `pending_review`. Dokumen yang ditandai `requires_coordinator_validation` (mis. LA MoM per
 *   kegiatan) setelah disetujui pembimbing menjadi `pending_coordinator`, lalu Koordinator TA memvalidasi
 *   (`approved`) atau mengembalikan (`revision_needed`). API unggah tetap langsung mengirim (draft = false).
 */
final class DocumentSubmissionService
{
    public function __construct(
        private readonly RequiredDocumentLookup $required,
        private readonly DocumentsGate $access,
        private readonly GroupAccessGate $groups,
        private readonly TimelineWindowService $timeline,
        private readonly FileStorageService $files,
        private readonly NotificationService $notifications,
        private readonly CoordinatorValidationPolicy $coordinatorPolicy,
    ) {}

    /**
     * Checklist tahap: [dokumen wajib, baris pengumpulan] per item.
     *
     * @return list<array{required: RequiredDocument, submission: DocumentSubmission}>
     *
     * @throws ResourceNotFoundException tahap bukan milik periode kelompok
     */
    public function checklist(GroupSummary $group, int $stageId): array
    {
        $docs = $this->required->forStage($group->id, $stageId);
        $members = array_map(fn ($m) => $m->studentId, $group->members);
        $rows = DocumentSubmission::query()->where('ta_group_id', $group->id)
            ->whereIn('required_document_id', array_map(fn ($d) => $d->id, $docs))->get()
            ->keyBy(fn (DocumentSubmission $s) => $s->required_document_id.':'.($s->student_id ?? 0));

        $out = [];
        foreach ($docs as $d) {
            foreach ($d->scope === 'per_student' ? $members : [null] as $studentId) {
                $row = $rows->get($d->id.':'.($studentId ?? 0))
                    ?? DocumentSubmission::query()->firstOrCreate(
                        ['ta_group_id' => $group->id, 'required_document_id' => $d->id, 'student_id' => $studentId],
                        ['status' => 'not_uploaded'],
                    );
                $out[] = ['required' => $d, 'submission' => $row];
            }
        }

        return $out;
    }

    /** Status jendela tahap untuk ditampilkan (null = tahap belum punya kegiatan timeline). */
    public function window(int $groupId, int $stageId): ?array
    {
        try {
            $w = $this->timeline->windowForStage($groupId, $stageId);
        } catch (ResourceNotFoundException) {
            return null;
        }

        return [
            'name' => $w->name,
            'phase' => $w->phase->value,
            'open' => in_array($w->phase->value, ['normal', 'extra'], true),
            'normal_open_at' => $w->normalOpenAt?->format(DATE_ATOM),
            'normal_close_at' => $w->normalCloseAt?->format(DATE_ATOM),
            'extra_open_at' => $w->extraOpenAt?->format(DATE_ATOM),
            'extra_close_at' => $w->extraCloseAt?->format(DATE_ATOM),
        ];
    }

    /** FR-M05-01, FR-M05-05: unggah / unggah ulang satu dokumen. */
    public function upload(GroupSummary $group, int $stageId, int $requiredDocumentId, UploadedFile $file, User $actor, bool $draft = false): DocumentSubmission
    {
        $this->access->authorize($this->access->isMember($group->id, $actor->id), 'mengunggah dokumen kelompok ini (khusus anggota)');
        if (! $group->supervisorsPublished) {
            throw RuleViolationException::because([new Reason('room_locked', 'Dokumen dibuka setelah pembimbing dipublikasikan (ruang tahap c).')], 'Pengumpulan dokumen belum dibuka.');
        }

        $doc = collect($this->required->forStage($group->id, $stageId))->firstWhere('id', $requiredDocumentId)
            ?? throw ValidationException::withMessages(['required_document_id' => 'Dokumen ini bukan dokumen wajib tahap tersebut.']);

        try {
            $this->timeline->assertOpen($group->id, $stageId);
        } catch (ResourceNotFoundException) {
            // tahap belum punya kegiatan timeline: tidak dibatasi waktu
        }

        Validator::make(['file' => $file], ['file' => ['required', new ValidUploadedFile(
            FileRule::fromAllowedFormats(implode(',', $doc->allowedFormats), $doc->maxSizeMb),
        )]])->validate();

        $studentId = $doc->scope === 'per_student' ? $actor->id : null;

        $row = DB::transaction(function () use ($group, $stageId, $doc, $file, $actor, $studentId, $draft) {
            $row = DocumentSubmission::query()->firstOrCreate(
                ['ta_group_id' => $group->id, 'required_document_id' => $doc->id, 'student_id' => $studentId],
                ['status' => 'not_uploaded'],
            );
            $row = DocumentSubmission::query()->lockForUpdate()->findOrFail($row->id);
            if ($row->status === 'approved') {
                throw RuleViolationException::because([new Reason('document_approved', 'Dokumen sudah disetujui pembimbing.')], 'Dokumen yang sudah disetujui tidak dapat diganti.');
            }
            if ($row->status === 'pending_coordinator') {
                throw RuleViolationException::because([new Reason('document_pending_coordinator', 'Dokumen sedang divalidasi Koordinator TA.')], 'Dokumen yang menunggu validasi Koordinator tidak dapat diganti.');
            }

            $meta = $this->files->store($file, new FileStoreRequest(
                uploadedBy: $actor->id, kind: Str::snake(Str::ascii($doc->name)), rule: FileRule::fromAllowedFormats(implode(',', $doc->allowedFormats), $doc->maxSizeMb),
                groupId: $group->id, stageId: $stageId, ownerUserId: $actor->id,
            ));
            $row->forceFill(['file_id' => $meta->id, 'status' => $draft ? 'draft' : 'pending_review', 'submitted_at' => $draft ? null : now()])->save();

            return $row;
        });

        if ($draft) {
            return $row;
        }
        $this->notifyUploaded($group, $row, $doc->name);

        return $row;
    }

    /** Prototipe v6: anggota mengirim draf yang sudah diperiksa ke pembimbing (draft → pending_review). */
    public function submit(DocumentSubmission $submission, User $actor): DocumentSubmission
    {
        $group = $this->groups->summary($submission->ta_group_id);
        $this->access->authorize($this->access->isMember($group->id, $actor->id), 'mengirim dokumen kelompok ini (khusus anggota)');
        $row = DB::transaction(function () use ($submission) {
            $locked = DocumentSubmission::query()->lockForUpdate()->findOrFail($submission->id);
            if ($locked->status !== 'draft' || $locked->file_id === null) {
                throw RuleViolationException::because([new Reason('not_draft', 'Hanya draf yang sudah berisi berkas yang dapat dikirim.')], 'Dokumen ini bukan draf.');
            }
            $locked->forceFill(['status' => 'pending_review', 'submitted_at' => now()])->save();

            return $locked;
        });
        $name = $this->required->find($group->id, $row->required_document_id)?->name ?? 'Dokumen';
        $this->notifyUploaded($group, $row, $name);

        return $row;
    }

    /** Anggota membatalkan draf (berkas draf dilepas; status kembali seperti sebelum diunggah). */
    public function discardDraft(DocumentSubmission $submission, User $actor): void
    {
        $this->access->authorize($this->access->isMember($submission->ta_group_id, $actor->id), 'menghapus draf dokumen kelompok ini (khusus anggota)');
        DB::transaction(function () use ($submission) {
            $locked = DocumentSubmission::query()->lockForUpdate()->findOrFail($submission->id);
            if ($locked->status !== 'draft') {
                throw RuleViolationException::because([new Reason('not_draft', 'Dokumen ini bukan draf.')], 'Dokumen ini bukan draf.');
            }
            // Pernah direview: kembali ke "Perlu revisi" (catatan pembimbing tetap tampil); belum: kembali kosong.
            $locked->forceFill(['status' => $locked->reviews()->exists() ? 'revision_needed' : 'not_uploaded', 'file_id' => null])->save();
        });
    }

    /** Prototipe v6: anggota menarik kiriman yang belum direview kembali menjadi draf. */
    public function withdraw(DocumentSubmission $submission, User $actor): void
    {
        $this->access->authorize($this->access->isMember($submission->ta_group_id, $actor->id), 'menarik dokumen kelompok ini (khusus anggota)');
        DB::transaction(function () use ($submission) {
            $locked = DocumentSubmission::query()->lockForUpdate()->findOrFail($submission->id);
            $lastReview = $locked->reviews()->max('reviewed_at');
            if ($locked->status !== 'pending_review' || ($lastReview !== null && $locked->submitted_at !== null && $locked->submitted_at->lessThan($lastReview))) {
                throw RuleViolationException::because([new Reason('not_withdrawable', 'Hanya kiriman yang belum direview yang dapat ditarik.')], 'Dokumen tidak dapat ditarik.');
            }
            $locked->forceFill(['status' => 'draft', 'submitted_at' => null])->save();
        });
    }

    private function notifyUploaded(GroupSummary $group, DocumentSubmission $row, string $docName): void
    {
        $this->notifications->notifyGroup($group->id, [GroupRole::PrimarySupervisor, GroupRole::SecondarySupervisor], new NotificationData(
            type: 'm1.document_uploaded',
            title: "Dokumen baru: {$docName}",
            body: "Kelompok {$group->name} mengirim {$docName}. Mohon direview.",
            routeName: 'm1.groups.documents.show',
            routeParams: ['group' => $group->id, 'documentSubmission' => $row->id],
            groupId: $group->id,
            dedupeKey: "m1.document_uploaded:{$row->id}:{$row->file_id}",
        ));
    }

    /** FR-M05-03 AC1–AC4: keputusan pembimbing. */
    public function review(DocumentSubmission $submission, User $actor, string $decision, ?string $comment): DocumentReview
    {
        $this->access->authorize($this->access->isSupervisor($submission->ta_group_id, $actor->id), 'mereview dokumen kelompok ini (khusus pembimbing)');
        $comment = $comment !== null ? trim($comment) : null;
        Validator::make(['decision' => $decision, 'comment' => $comment], [
            'decision' => ['required', Rule::in(['approved', 'revision_needed'])],
            'comment' => ['nullable', 'string', 'max:5000', 'required_if:decision,revision_needed'],
        ], ['comment.required_if' => 'Komentar wajib diisi untuk keputusan Perlu revisi.'])->validate();

        $review = DB::transaction(function () use ($submission, $actor, $decision, $comment) {
            $locked = DocumentSubmission::query()->lockForUpdate()->findOrFail($submission->id);
            if ($locked->status !== 'pending_review') {
                throw RuleViolationException::because([new Reason('not_pending_review', 'Status saat ini: '.$locked->status.'.')], 'Dokumen tidak sedang menunggu review.');
            }
            $review = DocumentReview::query()->create([
                'document_submission_id' => $locked->id, 'reviewer_id' => $actor->id, 'decision' => $decision,
                'comment' => $comment === '' ? null : $comment, 'reviewed_at' => now(),
            ]);
            $next = $decision === 'approved' && $this->coordinatorPolicy->requiresCoordinator($locked->required_document_id)
                ? 'pending_coordinator' : $decision;
            $locked->forceFill(['status' => $next])->save();

            return $review;
        });

        $name = $this->required->find($submission->ta_group_id, $submission->required_document_id)?->name ?? 'Dokumen';
        $keKoordinator = $decision === 'approved' && $submission->fresh()?->status === 'pending_coordinator';
        if ($keKoordinator) {
            $this->notifications->notifyGroup($submission->ta_group_id, [GroupRole::Coordinator], new NotificationData(
                type: 'm1.document_pending_coordinator',
                title: "$name {$this->groups->summary($submission->ta_group_id)->name} menunggu validasi",
                body: "Pembimbing sudah menyetujui $name.",
                routeName: 'm1.validasi-mom.index',
                groupId: $submission->ta_group_id,
                dedupeKey: "m1.document_pending_coordinator:{$review->id}",
            ));
        }
        $this->notifications->notifyGroup($submission->ta_group_id, [GroupRole::Member], new NotificationData(
            type: 'm1.document_reviewed',
            title: $decision === 'approved' ? ($keKoordinator ? "$name disetujui pembimbing" : "$name disetujui") : "$name perlu revisi",
            body: $decision === 'approved' ? ($keKoordinator ? "Pembimbing menyetujui $name. Menunggu validasi Koordinator TA." : "Pembimbing menyetujui $name.") : "Pembimbing meminta revisi $name: ".Str::limit((string) $comment, 150),
            routeName: 'm1.groups.documents.show',
            routeParams: ['group' => $submission->ta_group_id, 'documentSubmission' => $submission->id],
            groupId: $submission->ta_group_id,
            dedupeKey: "m1.document_reviewed:{$review->id}",
        ));

        return $review;
    }

    /** Prototipe v6 langkah 11: Koordinator TA memvalidasi (approved) atau mengembalikan (revision_needed, komentar wajib). */
    public function coordinatorDecide(DocumentSubmission $submission, User $actor, bool $approve, ?string $comment): DocumentReview
    {
        $this->access->authorize($this->access->isCoordinator($submission->ta_group_id, $actor->id), 'memvalidasi dokumen kelompok ini (khusus Koordinator TA)');
        $comment = $comment !== null ? trim($comment) : null;
        if (! $approve && ($comment === null || $comment === '')) {
            throw ValidationException::withMessages(['comment' => 'Catatan wajib diisi untuk mengembalikan dokumen.']);
        }
        $review = DB::transaction(function () use ($submission, $actor, $approve, $comment) {
            $locked = DocumentSubmission::query()->lockForUpdate()->findOrFail($submission->id);
            if ($locked->status !== 'pending_coordinator') {
                throw RuleViolationException::because([new Reason('not_pending_coordinator', 'Status saat ini: '.$locked->status.'.')], 'Dokumen tidak sedang menunggu validasi Koordinator.');
            }
            $review = DocumentReview::query()->create([
                'document_submission_id' => $locked->id, 'reviewer_id' => $actor->id, 'decision' => $approve ? 'approved' : 'revision_needed',
                'comment' => $comment === '' ? null : $comment, 'reviewed_at' => now(), 'level' => 'coordinator',
            ]);
            $locked->forceFill(['status' => $approve ? 'approved' : 'revision_needed'])->save();

            return $review;
        });

        $name = $this->required->find($submission->ta_group_id, $submission->required_document_id)?->name ?? 'Dokumen';
        $this->notifications->notifyGroup($submission->ta_group_id, [GroupRole::Member, GroupRole::PrimarySupervisor, GroupRole::SecondarySupervisor], new NotificationData(
            type: 'm1.document_validated',
            title: $approve ? "$name divalidasi Koordinator TA" : "$name dikembalikan Koordinator TA",
            body: $approve ? "$name dinyatakan valid." : Str::limit((string) $comment, 150),
            routeName: 'm1.groups.documents.show',
            routeParams: ['group' => $submission->ta_group_id, 'documentSubmission' => $submission->id],
            groupId: $submission->ta_group_id,
            dedupeKey: "m1.document_validated:{$review->id}",
        ));

        return $review;
    }

    /** @return Collection<int, DocumentReview> */
    public function reviews(DocumentSubmission $submission): Collection
    {
        return $submission->reviews()->with('reviewer:id,name')->get();
    }

    public function groupOf(DocumentSubmission $submission): GroupSummary
    {
        return $this->groups->summary($submission->ta_group_id);
    }
}
