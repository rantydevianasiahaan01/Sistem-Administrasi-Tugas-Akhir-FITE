<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Graduation\Services;

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Files\FileAccessService;
use App\Contracts\Modul1\Files\FileRule;
use App\Contracts\Modul1\Files\FileStorageService;
use App\Contracts\Modul1\Files\FileStoreRequest;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul2\Features\Graduation\Data\ArtifactReviewDecision;
use App\Modules\Modul2\Features\Graduation\Data\ArtifactReviewFile;
use App\Modules\Modul2\Features\Graduation\Data\ArtifactReviewItem;
use App\Modules\Modul2\Features\Graduation\Data\ArtifactStatus;
use App\Modules\Modul2\Features\Graduation\Data\ChecklistItem;
use App\Modules\Modul2\Features\Graduation\Models\FinalArtifact;
use App\Shared\Navigation\Menu;
use Carbon\CarbonImmutable;
use Database\Seeders\Modul2GraduationDemoSeeder;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * F11.2: pemeriksaan artefak akhir oleh Pembimbing 1 pada halaman Persetujuan (tab Sidang TA-II › Artefak Akhir).
 *
 * Hanya Pembimbing 1 aktif kelompok (group_lecturers.role = supervisor_1) yang melihat antrean dan boleh memutus;
 * Pembimbing 2 dan dosen lain ditolak. Setujui memanggil ArtifactWorkspace::approve untuk setiap butir (status
 * mahasiswa menjadi "Menunggu verifikasi BAAF"); Kembalikan memanggil ArtifactWorkspace::returnForFix untuk butir
 * yang ditandai tidak setuju (catatan wajib) dan menyetujui butir yang ditandai setuju, sehingga mahasiswa hanya
 * mengunggah ulang butir yang dikembalikan (AC-F11.1-02). Riwayat dibaca dari decision_history final_artifacts.
 */
final class SupervisorArtifactReview
{
    public const ACTIVITY = 'Artefak akhir';

    public const MARK_APPROVE = 'setujui';

    public const MARK_REJECT = 'tolak';

    /** Entri riwayat dari satu pemrosesan ditulis per butir; selisih detik kecil tetap dihitung satu keputusan. */
    private const DECISION_GAP_SECONDS = 5;

    public function __construct(
        private readonly GroupAccessGate $gate,
        private readonly ArtifactWorkspace $workspace,
        private readonly ArtifactChecklistReader $checklist,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * Antrean "Menunggu persetujuan": kelompok bimbingan utama dosen yang punya butir sedang diperiksa pembimbing.
     *
     * @return list<ArtifactReviewItem>
     */
    public function queueFor(User $user): array
    {
        $items = [];
        foreach ($this->pendingByGroup($this->primaryGroupIds($user)) as $groupId => $artifacts) {
            $items[] = $this->buildItem($this->gate->summary($groupId), $artifacts);
        }

        usort($items, static fn (ArtifactReviewItem $a, ArtifactReviewItem $b): int => $a->submittedAt <=> $b->submittedAt);

        return $items;
    }

    /** Jumlah kelompok yang artefak akhirnya menunggu dosen ini (lencana tab, sub-tab, dan menu). */
    public function pendingCountFor(User $user): int
    {
        try {
            return count($this->pendingByGroup($this->primaryGroupIds($user)));
        } catch (Throwable) {
            return 0;
        }
    }

    /**
     * @throws NotAuthorizedException bila dosen bukan Pembimbing 1 kelompok
     * @throws ResourceNotFoundException bila kelompok tidak ada
     */
    public function authorize(User $user, int $groupId): GroupSummary
    {
        if ($this->accountType($user) !== AccountType::Lecturer) {
            throw NotAuthorizedException::for('memeriksa artefak akhir');
        }

        $summary = $this->gate->summary($groupId);

        if (! $this->gate->isPrimarySupervisor($groupId, (int) $user->id)) {
            throw NotAuthorizedException::for('memeriksa artefak akhir kelompok yang bukan bimbingan utama Anda');
        }

        return $summary;
    }

    /** Rincian kelompok untuk "Pratinjau"; null bila tidak ada lagi butir yang menunggu. */
    public function detailFor(User $user, int $groupId): ?ArtifactReviewItem
    {
        $summary = $this->authorize($user, $groupId);
        $artifacts = $this->pendingByGroup([$groupId])[$groupId] ?? [];

        return $artifacts === [] ? null : $this->buildItem($summary, $artifacts);
    }

    /**
     * Setujui artefak: setiap butir yang menunggu harus ditandai setuju.
     *
     * @param  array<string, string>  $marks  kunci berkas → setujui|tolak
     */
    public function approve(User $user, int $groupId, array $marks): int
    {
        $summary = $this->authorize($user, $groupId);
        $artifacts = $this->pendingOrFail($groupId);

        foreach ($artifacts as $artifact) {
            if (($marks[ArtifactReviewFile::keyFor($artifact->id)] ?? null) !== self::MARK_APPROVE) {
                throw RuleViolationException::because([new Reason('artifact_not_all_approved', 'Tandai setiap berkas Setuju sebelum menyetujui artefak.')]);
            }
        }

        DB::transaction(function () use ($artifacts, $user): void {
            foreach ($artifacts as $artifact) {
                $this->workspace->approve($artifact, (int) $user->id);
            }
        });

        $this->notifyMembers($summary, 'final_artifacts_approved', 'Artefak akhir disetujui pembimbing',
            "Artefak akhir kelompok {$summary->officialCode} disetujui Pembimbing 1 dan menunggu verifikasi BAAF.");
        $this->notifyBaaf($summary);

        return count($artifacts);
    }

    /**
     * Kembalikan artefak: butir bertanda tidak setuju dikembalikan bercatatan, butir bertanda setuju disetujui.
     *
     * @param  array<string, string>  $marks  kunci berkas → setujui|tolak
     * @return list<string> nama butir yang dikembalikan
     */
    public function returnForFix(User $user, int $groupId, array $marks, string $note): array
    {
        $summary = $this->authorize($user, $groupId);
        $note = trim($note);

        if ($note === '') {
            throw RuleViolationException::because([new Reason('note_required', 'Catatan untuk mahasiswa wajib diisi.')]);
        }

        $artifacts = $this->pendingOrFail($groupId);
        $rejected = array_values(array_filter($artifacts, static fn (FinalArtifact $a): bool => ($marks[ArtifactReviewFile::keyFor($a->id)] ?? null) === self::MARK_REJECT));

        if ($rejected === []) {
            throw RuleViolationException::because([new Reason('artifact_none_rejected', 'Tandai minimal satu berkas Tidak setuju untuk mengembalikan artefak.')]);
        }

        $approved = array_values(array_filter($artifacts, static fn (FinalArtifact $a): bool => ($marks[ArtifactReviewFile::keyFor($a->id)] ?? null) === self::MARK_APPROVE));

        DB::transaction(function () use ($approved, $rejected, $user, $note): void {
            foreach ($approved as $artifact) {
                $this->workspace->approve($artifact, (int) $user->id);
            }
            foreach ($rejected as $artifact) {
                $this->workspace->returnForFix($artifact, (int) $user->id, $note);
            }
        });

        $labels = array_map(fn (FinalArtifact $a): string => $this->label($a, $this->checklistItems([$a])), $rejected);

        $this->notifyMembers($summary, 'final_artifacts_returned', 'Artefak akhir dikembalikan pembimbing',
            'Perbaiki: '.implode(', ', $labels).'. Catatan: '.$note);

        return $labels;
    }

    /**
     * Riwayat keputusan dosen ini atas artefak akhir kelompok bimbingan utamanya, terbaru lebih dulu.
     *
     * @return list<ArtifactReviewDecision>
     */
    public function historyFor(User $user): array
    {
        $groupIds = $this->primaryGroupIds($user);
        if ($groupIds === []) {
            return [];
        }

        $lecturerId = (int) $user->id;
        $artifacts = FinalArtifact::query()->whereIn('ta_group_id', $groupIds)->orderBy('id')->get()->all();
        $items = $this->checklistItems($artifacts);

        /** @var array<int, list<array{at: CarbonImmutable, action: string, note: ?string, artifact: FinalArtifact}>> $entries */
        $entries = [];
        foreach ($artifacts as $artifact) {
            foreach ($artifact->decision_history ?? [] as $entry) {
                $action = $entry['action'] ?? null;
                if ((int) ($entry['by'] ?? 0) !== $lecturerId || ! in_array($action, [FinalArtifact::ACTION_APPROVE, FinalArtifact::ACTION_RETURN], true)) {
                    continue;
                }
                $entries[$artifact->ta_group_id][] = [
                    'at' => CarbonImmutable::parse((string) $entry['at']),
                    'action' => $action,
                    'note' => $entry['note'] ?? null,
                    'artifact' => $artifact,
                ];
            }
        }

        $decisions = [];
        foreach ($entries as $groupId => $groupEntries) {
            usort($groupEntries, static fn (array $a, array $b): int => $a['at'] <=> $b['at']);
            $summary = $this->gate->summary($groupId);

            foreach ($this->batches($groupEntries) as $batch) {
                $decisions[] = $this->buildDecision($summary, $batch, $items, (string) $user->name);
            }
        }

        usort($decisions, static fn (ArtifactReviewDecision $a, ArtifactReviewDecision $b): int => $b->decidedAt <=> $a->decidedAt);

        return $decisions;
    }

    public function findDecision(User $user, string $decisionId): ?ArtifactReviewDecision
    {
        foreach ($this->historyFor($user) as $decision) {
            if ($decision->id === $decisionId) {
                return $decision;
            }
        }

        return null;
    }

    /** Tautan "Lihat": URL tautan apa adanya atau URL pratinjau bertanda tangan untuk berkas. */
    public function viewUrl(ArtifactReviewFile $file, User $user): ?string
    {
        if ($file->linkUrl !== null) {
            return $file->linkUrl;
        }

        if ($file->fileId === null) {
            return null;
        }

        try {
            return app(FileAccessService::class)->previewUrl($file->fileId, (int) $user->id)->url;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Demo lokal (?simulasi=artefak…): kelompok bimbingan utama dosen (TAIF-1 bila ada) mendapat checklist contoh,
     * seluruh butir diisi contoh lalu dikirim ke pembimbing. Artefak lama kelompok itu dihapus agar riwayat kosong.
     */
    public function seedDemo(User $user): ?int
    {
        if (! ArtifactSamples::allowed()) {
            return null;
        }

        try {
            $summaries = array_map(fn (int $id): GroupSummary => $this->gate->summary($id), $this->primaryGroupIds($user));
        } catch (Throwable) {
            return null;
        }

        usort($summaries, static fn (GroupSummary $a, GroupSummary $b): int => [$a->officialCode !== 'TAIF-1', $a->id] <=> [$b->officialCode !== 'TAIF-1', $b->id]);
        $group = $summaries[0] ?? null;
        $studentId = $group?->members[0]->studentId ?? null;

        if ($group === null || $studentId === null) {
            return null;
        }

        Modul2GraduationDemoSeeder::checklist($group->studyProgramId, $group->periodId);
        $items = $this->workspace->items($group);

        DB::transaction(function () use ($group, $studentId, $items): void {
            FinalArtifact::query()->where('ta_group_id', $group->id)->delete();

            foreach ($items as $item) {
                $content = ArtifactSamples::content($item, $group->officialCode);

                if ($item->isLink()) {
                    $this->workspace->saveLink($group, $studentId, $item, $content);

                    continue;
                }

                $file = app(FileStorageService::class)->store(ArtifactSamples::file($content), new FileStoreRequest(
                    uploadedBy: $studentId,
                    kind: 'artefak_akhir',
                    rule: new FileRule($item->fileFormats(), $item->maxSizeMb),
                    groupId: $group->id,
                    ownerUserId: $studentId,
                ));
                $this->workspace->saveFile($group, $studentId, $item, $file->id);
            }

            $this->workspace->submit($group, $studentId, $items);
        });

        return $group->id;
    }

    /** @return list<int> kelompok tempat dosen menjadi Pembimbing 1 aktif */
    private function primaryGroupIds(User $user): array
    {
        if ($this->accountType($user) !== AccountType::Lecturer) {
            return [];
        }

        $ids = DB::table('group_lecturers')->where('lecturer_id', $user->id)->where('role', 'supervisor_1')->where('is_active', true)
            ->orderBy('ta_group_id')->pluck('ta_group_id')->map(static fn ($id): int => (int) $id)->unique()->values()->all();

        return array_values(array_filter($ids, fn (int $id): bool => $this->gate->isPrimarySupervisor($id, (int) $user->id)));
    }

    /**
     * @param  list<int>  $groupIds
     * @return array<int, list<FinalArtifact>> butir yang sedang diperiksa pembimbing per kelompok
     */
    private function pendingByGroup(array $groupIds): array
    {
        if ($groupIds === []) {
            return [];
        }

        $pending = [];
        $artifacts = FinalArtifact::query()->whereIn('ta_group_id', $groupIds)->where('status', 'uploaded')->orderBy('id')->get();

        foreach ($artifacts as $artifact) {
            if ($artifact->presentStatus() === ArtifactStatus::SupervisorReview) {
                $pending[$artifact->ta_group_id][] = $artifact;
            }
        }

        return $pending;
    }

    /** @return list<FinalArtifact> */
    private function pendingOrFail(int $groupId): array
    {
        $artifacts = $this->pendingByGroup([$groupId])[$groupId] ?? [];

        if ($artifacts === []) {
            throw RuleViolationException::because([new Reason('artifact_not_pending', 'Artefak kelompok ini tidak lagi menunggu persetujuan Anda.')]);
        }

        return $artifacts;
    }

    /** @param  list<FinalArtifact>  $artifacts */
    private function buildItem(GroupSummary $summary, array $artifacts): ArtifactReviewItem
    {
        $items = $this->checklistItems($artifacts);
        $submittedAt = null;

        foreach ($artifacts as $artifact) {
            $at = $this->lastSubmitAt($artifact);
            if ($at !== null && ($submittedAt === null || $at > $submittedAt)) {
                $submittedAt = $at;
            }
        }

        $classes = DB::table('users')->whereIn('id', array_map(static fn ($m): int => $m->studentId, $summary->members))->pluck('class', 'id');
        $members = array_map(static fn ($m): array => [
            'id' => $m->studentId,
            'name' => $m->name,
            'nim' => (string) $m->username,
            'classLabel' => (string) ($classes[$m->studentId] ?? '—'),
            'initials' => Menu::initials($m->name),
        ], $summary->members);

        return new ArtifactReviewItem(
            groupId: $summary->id,
            groupCode: $summary->officialCode,
            studyProgramCode: $this->checklist->programCode($summary->studyProgramId),
            title: $this->title($summary),
            field: $this->field($summary->id),
            members: array_values($members),
            memberNames: array_values(array_map(static fn (array $m): string => $m['name'], $members)),
            primarySupervisor: $this->lecturerName($summary, GroupRole::PrimarySupervisor) ?? '—',
            secondarySupervisor: $this->lecturerName($summary, GroupRole::SecondarySupervisor),
            submittedAt: $submittedAt ?? CarbonImmutable::now(),
            files: array_map(fn (FinalArtifact $a): ArtifactReviewFile => $this->file($a, $items), $artifacts),
        );
    }

    /**
     * @param  list<array{at: CarbonImmutable, action: string, note: ?string, artifact: FinalArtifact}>  $batch
     * @param  array<int, ChecklistItem>  $items
     */
    private function buildDecision(GroupSummary $summary, array $batch, array $items, string $lecturerName): ArtifactReviewDecision
    {
        $files = [];
        $marks = [];
        $note = null;

        foreach ($batch as $entry) {
            $file = $this->file($entry['artifact'], $items);
            $files[$file->key] = $file;
            $marks[$file->key] = $entry['action'] === FinalArtifact::ACTION_RETURN ? self::MARK_REJECT : self::MARK_APPROVE;
            if ($entry['action'] === FinalArtifact::ACTION_RETURN && $entry['note'] !== null) {
                $note = $entry['note'];
            }
        }

        $decidedAt = end($batch)['at'];

        return new ArtifactReviewDecision(
            id: $summary->id.'-'.$batch[0]['at']->getTimestamp(),
            groupId: $summary->id,
            groupCode: $summary->officialCode,
            title: $this->title($summary),
            memberNames: array_values(array_map(static fn ($m): string => $m->name, $summary->members)),
            decidedAt: $decidedAt,
            approved: ! in_array(self::MARK_REJECT, $marks, true),
            note: $note,
            decidedByName: $lecturerName,
            files: array_values($files),
            fileMarks: $marks,
        );
    }

    /**
     * @param  list<array{at: CarbonImmutable, action: string, note: ?string, artifact: FinalArtifact}>  $entries  urut waktu
     * @return list<list<array{at: CarbonImmutable, action: string, note: ?string, artifact: FinalArtifact}>>
     */
    private function batches(array $entries): array
    {
        $batches = [];
        $current = [];

        foreach ($entries as $entry) {
            $last = $current === [] ? null : end($current)['at'];
            if ($last !== null && $entry['at']->getTimestamp() - $last->getTimestamp() > self::DECISION_GAP_SECONDS) {
                $batches[] = $current;
                $current = [];
            }
            $current[] = $entry;
        }

        if ($current !== []) {
            $batches[] = $current;
        }

        return $batches;
    }

    /** @param  array<int, ChecklistItem>  $items */
    private function file(FinalArtifact $artifact, array $items): ArtifactReviewFile
    {
        $item = $items[$artifact->required_document_id] ?? null;
        $content = $artifact->link_url ?? $this->fileName($artifact->file_id) ?? '';

        return new ArtifactReviewFile(
            key: ArtifactReviewFile::keyFor($artifact->id),
            artifactId: $artifact->id,
            label: $this->label($artifact, $items),
            content: $content,
            spec: $item?->spec() ?? '',
            fileId: $artifact->link_url === null ? $artifact->file_id : null,
            linkUrl: $artifact->link_url,
        );
    }

    /** @param  array<int, ChecklistItem>  $items */
    private function label(FinalArtifact $artifact, array $items): string
    {
        $item = $items[$artifact->required_document_id] ?? null;
        $label = $item?->name ?? 'Artefak akhir';

        if ($item?->scope === 'per_student') {
            $student = DB::table('users')->where('id', $artifact->student_id)->value('name');
            $label .= $student !== null ? " — $student" : '';
        }

        return $label;
    }

    /**
     * Butir checklist untuk artefak (termasuk butir yang sudah dinonaktifkan Koordinator setelah dikirim).
     *
     * @param  list<FinalArtifact>  $artifacts
     * @return array<int, ChecklistItem>
     */
    private function checklistItems(array $artifacts): array
    {
        $ids = array_values(array_unique(array_map(static fn (FinalArtifact $a): int => $a->required_document_id, $artifacts)));

        if ($ids === []) {
            return [];
        }

        return DB::table('required_documents')->whereIn('id', $ids)
            ->get(['id', 'name', 'allowed_formats', 'max_size_mb', 'scope', 'is_required'])
            ->mapWithKeys(static fn (object $row): array => [(int) $row->id => ChecklistItem::fromRow($row)])
            ->all();
    }

    private function lastSubmitAt(FinalArtifact $artifact): ?CarbonImmutable
    {
        $at = null;
        foreach ($artifact->decision_history ?? [] as $entry) {
            if (($entry['action'] ?? null) === FinalArtifact::ACTION_SUBMIT && isset($entry['at'])) {
                $at = CarbonImmutable::parse((string) $entry['at']);
            }
        }

        return $at;
    }

    private function title(GroupSummary $summary): string
    {
        $title = $summary->currentTitle;

        if ($title === null || trim($title) === '') {
            $title = DB::table('title_proposals')->where('ta_group_id', $summary->id)->whereIn('status', ['approved', 'selected'])
                ->orderByDesc('id')->value('title');
        }

        return $title !== null && trim((string) $title) !== '' ? (string) $title : 'Judul Tugas Akhir';
    }

    private function field(int $groupId): string
    {
        $field = DB::table('title_proposals')->where('ta_group_id', $groupId)->whereIn('status', ['approved', 'selected'])
            ->orderByDesc('id')->value('field');

        return $field !== null && trim((string) $field) !== '' ? (string) $field : '—';
    }

    private function lecturerName(GroupSummary $summary, GroupRole $role): ?string
    {
        foreach ($summary->lecturers as $lecturer) {
            if ($lecturer->role === $role) {
                return $lecturer->name;
            }
        }

        return null;
    }

    private function fileName(?int $fileId): ?string
    {
        return $fileId === null ? null : DB::table('files')->where('id', $fileId)->value('original_name');
    }

    private function accountType(User $user): ?AccountType
    {
        $type = $user->account_type;

        return is_string($type) ? AccountType::tryFrom($type) : $type;
    }

    /** DEF-BB-001: seluruh artefak disetujui Pembimbing 1 → semua akun BAAF aktif diberi tahu untuk memverifikasi. */
    private function notifyBaaf(GroupSummary $summary): void
    {
        try {
            $ids = DB::table('users')->where('account_type', AccountType::Baaf->value)->where('is_active', true)
                ->pluck('id')->map(static fn ($id): int => (int) $id)->all();

            if ($ids === []) {
                return;
            }

            $this->notifications->notifyMany($ids, new NotificationData(
                type: 'final_artifacts_awaiting_baaf',
                title: 'Artefak akhir menunggu verifikasi',
                body: "Artefak akhir kelompok {$summary->officialCode} telah disetujui Pembimbing 1 dan menunggu verifikasi BAAF.",
                routeName: 'm2.graduation.index',
                groupId: $summary->id,
                dedupeKey: "final_artifacts_awaiting_baaf:{$summary->id}:".now()->format('YmdHi'),
            ));
        } catch (Throwable $e) {
            report($e); // notifikasi tidak boleh menggagalkan keputusan pembimbing
        }
    }

    private function notifyMembers(GroupSummary $summary, string $type, string $title, string $body): void
    {
        try {
            $this->notifications->notifyGroup($summary->id, [GroupRole::Member], new NotificationData(
                type: $type, title: $title, body: $body, routeName: 'm2.artifacts.mine', groupId: $summary->id,
                dedupeKey: "$type:{$summary->id}:".now()->format('YmdHi'),
            ));
        } catch (Throwable $e) {
            report($e); // notifikasi tidak boleh menggagalkan keputusan pembimbing
        }
    }
}
