<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Documents\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Configuration\ConfigurationReader;
use App\Contracts\Modul1\Configuration\RequiredDocument;
use App\Contracts\Modul1\Files\FileRule;
use App\Contracts\Modul1\Files\FileStorageService;
use App\Contracts\Modul1\Files\FileStoreRequest;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Contracts\Modul1\Timeline\TimelineWindowService;
use App\Contracts\Modul1\Timeline\WindowPhase;
use App\Modules\Modul1\Contracts\Workspace\RoomActor;
use App\Modules\Modul1\Features\Documents\Models\DocumentReview;
use App\Modules\Modul1\Features\Documents\Models\DocumentSubmission;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Dokumen kerja per tahap (FR-M05-01/-03/-05, Route API §9). Item per_group cukup diunggah satu anggota, item per_student
 * oleh tiap anggota. Unggah ulang menggantikan file aktif (satu pengumpulan per item). Pembimbing kelompok mereview:
 * approved atau revision_needed (komentar wajib).
 *
 * Jendela unggah: bila timeline tahap memuat kegiatan pengumpulan dokumen ("dokumen"/"unggah" pada nama), unggahan
 * hanya diterima saat jendelanya Normal/Tambahan (409 bila tutup); bila tidak ada, unggahan tidak dibatasi timeline.
 */
final class DocumentService
{
    public function __construct(
        private readonly ConfigurationReader $config,
        private readonly FileStorageService $files,
        private readonly NotificationService $notifications,
        private readonly TimelineWindowService $timeline,
    ) {}

    /**
     * Checklist per tahap untuk ruang kelompok.
     *
     * @return list<array{stage_id:int, stage:string, phase:string, window:array{open:bool, label:string}, items:list<array<string,mixed>>}>
     */
    public function checklist(RoomActor $actor): array
    {
        $groupId = $actor->group->id;
        try {
            $stages = $this->config->snapshotForGroup($groupId)->stages;
        } catch (Throwable) {
            return [];
        }
        usort($stages, fn ($a, $b) => $a->order <=> $b->order);
        $subs = DocumentSubmission::query()->with(['reviews', 'similarity'])->where('ta_group_id', $groupId)->get();
        $result = [];
        foreach ($stages as $stage) {
            try {
                $required = $this->config->requiredDocumentsForStage($groupId, $stage->id);
            } catch (Throwable) {
                $required = [];
            }
            if ($required === []) {
                continue;
            }
            $items = [];
            foreach ($required as $doc) {
                $owners = $doc->scope === 'per_student'
                    ? array_map(fn ($m) => [$m->studentId, $m->name], $actor->group->members)
                    : [[null, 'Kelompok']];
                foreach ($owners as [$studentId, $who]) {
                    $sub = $subs->first(fn ($s) => $s->required_document_id === $doc->id && $s->student_id === $studentId);
                    $items[] = ['doc' => $doc, 'student_id' => $studentId, 'who' => $who, 'submission' => $sub,
                        'status' => $sub?->status ?? 'not_uploaded'];
                }
            }
            $result[] = ['stage_id' => $stage->id, 'stage' => $stage->name, 'phase' => $stage->phase,
                'window' => $this->window($groupId, $stage->id), 'items' => $items];
        }

        return $result;
    }

    /** @return array{open: bool, label: string} */
    public function window(int $groupId, int $stageId): array
    {
        try {
            $acts = array_values(array_filter($this->timeline->activitiesForStage($groupId, $stageId),
                fn ($w) => preg_match('/dokumen|unggah/i', $w->name) === 1));
        } catch (Throwable) {
            $acts = [];
        }
        if ($acts === []) {
            return ['open' => true, 'label' => 'Jendela unggah terbuka'];
        }
        foreach ($acts as $w) {
            if (in_array($w->phase, [WindowPhase::Normal, WindowPhase::Extra], true)) {
                return ['open' => true, 'label' => $w->phase === WindowPhase::Extra ? 'Jendela tambahan terbuka' : 'Jendela unggah terbuka'];
            }
        }

        return ['open' => false, 'label' => $acts[0]->phase === WindowPhase::NotOpen ? 'Jendela unggah belum dibuka' : 'Jendela unggah ditutup'];
    }

    public function upload(RoomActor $actor, int $stageId, int $requiredDocumentId, ?UploadedFile $file): DocumentSubmission
    {
        if (! $actor->roomOpen()) {
            throw RuleViolationException::because([new Reason('supervisors_not_published', 'Pembimbing belum dipublikasikan.')]);
        }
        if (! $actor->isStudent()) {
            throw RuleViolationException::because([new Reason('not_member', 'Hanya anggota kelompok yang mengunggah dokumen.')]);
        }
        $groupId = $actor->group->id;
        $doc = $this->requiredDocument($groupId, $stageId, $requiredDocumentId);
        if (! $this->window($groupId, $stageId)['open']) {
            throw RuleViolationException::because([new Reason('window_closed', 'Jendela unggah dokumen tahap ini sedang tutup.')]);
        }
        if ($file === null) {
            throw ValidationException::withMessages(['file' => 'Berkas wajib dilampirkan.']);
        }
        $studentId = $doc->scope === 'per_student' ? $actor->userId : null;
        $sub = DocumentSubmission::query()->where('ta_group_id', $groupId)->where('required_document_id', $doc->id)
            ->where('student_id', $studentId)->first();
        if ($sub !== null && ! in_array($sub->status, ['not_uploaded', 'revision_needed', 'pending_review'], true)) {
            throw RuleViolationException::because([new Reason('document_locked', 'Dokumen ini sudah disetujui pembimbing.')]);
        }

        $meta = $this->files->store($file, new FileStoreRequest(uploadedBy: $actor->userId,
            kind: preg_replace('/\W+/', '', $doc->name) ?: 'Dokumen', rule: new FileRule($doc->allowedFormats, $doc->maxSizeMb),
            groupId: $groupId, stageId: $stageId, ownerUserId: $actor->userId));

        $sub ??= new DocumentSubmission(['ta_group_id' => $groupId, 'required_document_id' => $doc->id, 'student_id' => $studentId]);
        $sub->forceFill(['file_id' => $meta->id, 'status' => 'pending_review'])->save();

        $this->notifications->notifyGroup($groupId, [GroupRole::PrimarySupervisor, GroupRole::SecondarySupervisor],
            $this->note($actor, 'document_uploaded', "{$doc->name} {$actor->group->name} menunggu review", 'Diunggah anggota kelompok.'));

        return $sub;
    }

    public function review(RoomActor $actor, DocumentSubmission $sub, string $decision, string $comment): void
    {
        abort_unless($sub->ta_group_id === $actor->group->id, 404);
        if (! $actor->isSupervisor()) {
            throw RuleViolationException::because([new Reason('not_supervisor', 'Hanya pembimbing kelompok yang mereview dokumen.')]);
        }
        if (! in_array($decision, ['approved', 'revision_needed'], true)) {
            throw ValidationException::withMessages(['decision' => 'Keputusan tidak dikenal.']);
        }
        if ($decision === 'revision_needed' && trim($comment) === '') {
            throw ValidationException::withMessages(['comment' => 'Catatan wajib diisi untuk permintaan revisi.']);
        }
        if ($sub->status !== 'pending_review') {
            throw RuleViolationException::because([new Reason('not_pending', 'Dokumen ini tidak sedang menunggu review.')]);
        }
        DB::transaction(function () use ($actor, $sub, $decision, $comment) {
            DocumentReview::query()->create(['document_submission_id' => $sub->id, 'reviewer_id' => $actor->userId,
                'decision' => $decision, 'comment' => trim($comment) !== '' ? trim($comment) : null, 'reviewed_at' => now()]);
            $sub->forceFill(['status' => $decision])->save();
        });
        $this->notifications->notifyGroup($actor->group->id, [GroupRole::Member], $this->note($actor,
            $decision === 'approved' ? 'document_approved' : 'document_revision', 'Dokumen '.($decision === 'approved' ? 'disetujui' : 'perlu revisi'),
            trim($comment) !== '' ? trim($comment) : 'Keputusan review pembimbing tercatat.'));
    }

    public function pendingFor(RoomActor $actor): int
    {
        $q = DocumentSubmission::query()->where('ta_group_id', $actor->group->id);

        return match (true) {
            $actor->isStudent() => (clone $q)->where('status', 'revision_needed')->where(fn ($w) => $w->whereNull('student_id')->orWhere('student_id', $actor->userId))->count(),
            $actor->isSupervisor() => (clone $q)->where('status', 'pending_review')->count(),
            default => 0,
        };
    }

    public function requiredDocument(int $groupId, int $stageId, int $requiredDocumentId): RequiredDocument
    {
        foreach ($this->config->requiredDocumentsForStage($groupId, $stageId) as $d) {
            if ($d->id === $requiredDocumentId) {
                return $d;
            }
        }
        throw ValidationException::withMessages(['required_document_id' => 'Dokumen ini bukan dokumen wajib tahap tersebut.']);
    }

    private function note(RoomActor $actor, string $type, string $title, string $body): NotificationData
    {
        return new NotificationData(type: $type, title: $title, body: $body, routeName: 'm1.groups.documents',
            routeParams: ['group' => $actor->group->id], groupId: $actor->group->id);
    }
}
