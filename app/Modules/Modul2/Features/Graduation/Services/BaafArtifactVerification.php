<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Graduation\Services;

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Files\FileAccessService;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul2\Features\Graduation\Data\ArtifactReviewDecision;
use App\Modules\Modul2\Features\Graduation\Data\ArtifactReviewFile;
use App\Modules\Modul2\Features\Graduation\Data\ArtifactStatus;
use App\Modules\Modul2\Features\Graduation\Data\ArtifactVerificationItem;
use App\Modules\Modul2\Features\Graduation\Data\ChecklistItem;
use App\Modules\Modul2\Features\Graduation\Models\FinalArtifact;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Verifikasi artefak akhir oleh BAAF (Kelulusan › Verifikasi Artefak, lintas seluruh prodi FITE).
 *
 * Antrean: kelompok yang seluruh butir artefaknya sudah disetujui Pembimbing 1 (status "Menunggu verifikasi BAAF")
 * dan tidak ada butir yang masih diunggah, diperiksa pembimbing, atau perlu perbaikan.
 * - Terima: setiap butir harus ditandai Terima; ArtifactWorkspace::acceptByBaaf per butir (mahasiswa: "Diterima BAAF").
 * - Kembalikan: butir bertanda Tidak diterima dikembalikan lewat ArtifactWorkspace::returnForFix (catatan wajib),
 *   butir bertanda Terima langsung diterima, sehingga mahasiswa hanya mengunggah ulang butir yang dikembalikan.
 * Riwayat dibaca dari decision_history final_artifacts (baaf_accept dan return oleh akun BAAF).
 *
 * Artefak akhir hanya ada pada kegiatan Sidang TA-II; tab kegiatan lain ditampilkan kosong.
 */
final class BaafArtifactVerification
{
    public const ACTIVITY = 'Artefak akhir';

    /** Tab kegiatan asesmen halaman Verifikasi Artefak (kunci URL → label). */
    public const TABS = [
        'seminar-proposal' => 'Seminar Proposal',
        'sidang-ta1' => 'Sidang TA-I',
        'seminar-hasil' => 'Seminar Hasil',
        'sidang-ta2' => 'Sidang TA-II',
    ];

    /** Tab tempat artefak akhir diverifikasi. */
    public const ARTIFACT_TAB = 'sidang-ta2';

    public const MARK_ACCEPT = 'terima';

    public const MARK_REJECT = 'tolak';

    /** Entri riwayat dari satu pemrosesan ditulis per butir; selisih detik kecil tetap dihitung satu keputusan. */
    private const DECISION_GAP_SECONDS = 5;

    public function __construct(
        private readonly GroupAccessGate $gate,
        private readonly ArtifactWorkspace $workspace,
        private readonly GroupProfile $profile,
        private readonly NotificationService $notifications,
    ) {}

    /** @throws NotAuthorizedException bila bukan akun BAAF aktif */
    public function authorize(?User $user): void
    {
        if ($user === null || ! $user->is_active || $this->accountType($user) !== AccountType::Baaf) {
            throw NotAuthorizedException::for('memverifikasi artefak akhir');
        }
    }

    /** @return list<ArtifactVerificationItem> antrean, yang disetujui pembimbing lebih dulu tampil lebih atas */
    public function queue(User $user): array
    {
        $this->authorize($user);

        $items = [];
        foreach ($this->pendingByGroup() as $groupId => $artifacts) {
            $items[] = $this->buildItem($this->gate->summary($groupId), $artifacts);
        }

        usort($items, static fn (ArtifactVerificationItem $a, ArtifactVerificationItem $b): int => $a->approvedAt <=> $b->approvedAt);

        return $items;
    }

    /** Jumlah kelompok yang menunggu verifikasi BAAF (lencana menu dan tab Sidang TA-II). */
    public function pendingCount(): int
    {
        try {
            return count($this->pendingByGroup());
        } catch (Throwable) {
            return 0;
        }
    }

    /** Rincian "Pratinjau"; null bila kelompok tidak lagi menunggu verifikasi. */
    public function detail(User $user, int $groupId): ?ArtifactVerificationItem
    {
        $this->authorize($user);
        $summary = $this->gate->summary($groupId); // ResourceNotFoundException bila kelompok tidak ada
        $artifacts = $this->pendingByGroup([$groupId])[$groupId] ?? [];

        return $artifacts === [] ? null : $this->buildItem($summary, $artifacts);
    }

    /**
     * Terima artefak akhir: setiap butir yang menunggu harus ditandai Terima.
     *
     * @param  array<string, string>  $marks  kunci berkas → terima|tolak
     */
    public function accept(User $user, int $groupId, array $marks): int
    {
        $this->authorize($user);
        $summary = $this->gate->summary($groupId);
        $artifacts = $this->pendingOrFail($groupId);

        foreach ($artifacts as $artifact) {
            if (($marks[ArtifactReviewFile::keyFor($artifact->id)] ?? null) !== self::MARK_ACCEPT) {
                throw RuleViolationException::because([new Reason('artifact_not_all_accepted', 'Tandai setiap berkas Terima sebelum menerima artefak akhir.')]);
            }
        }

        DB::transaction(function () use ($artifacts, $user): void {
            foreach ($artifacts as $artifact) {
                $this->workspace->acceptByBaaf($artifact, (int) $user->id);
            }
        });

        $this->notifyMembers($summary, 'final_artifacts_accepted', 'Artefak akhir diterima BAAF',
            "Artefak akhir kelompok {$summary->officialCode} telah diverifikasi dan diterima BAAF.");

        return count($artifacts);
    }

    /**
     * Kembalikan artefak: butir bertanda Tidak diterima dikembalikan bercatatan, butir bertanda Terima diterima.
     *
     * @param  array<string, string>  $marks  kunci berkas → terima|tolak
     * @return list<string> nama butir yang dikembalikan
     */
    public function returnForFix(User $user, int $groupId, array $marks, string $note): array
    {
        $this->authorize($user);
        $summary = $this->gate->summary($groupId);
        $note = trim($note);

        if ($note === '') {
            throw RuleViolationException::because([new Reason('note_required', 'Catatan untuk mahasiswa wajib diisi.')]);
        }

        $artifacts = $this->pendingOrFail($groupId);
        $rejected = array_values(array_filter($artifacts, static fn (FinalArtifact $a): bool => ($marks[ArtifactReviewFile::keyFor($a->id)] ?? null) === self::MARK_REJECT));

        if ($rejected === []) {
            throw RuleViolationException::because([new Reason('artifact_none_rejected', 'Tandai minimal satu berkas Tidak diterima untuk mengembalikan artefak.')]);
        }

        $accepted = array_values(array_filter($artifacts, static fn (FinalArtifact $a): bool => ($marks[ArtifactReviewFile::keyFor($a->id)] ?? null) === self::MARK_ACCEPT));

        DB::transaction(function () use ($accepted, $rejected, $user, $note): void {
            foreach ($accepted as $artifact) {
                $this->workspace->acceptByBaaf($artifact, (int) $user->id);
            }
            foreach ($rejected as $artifact) {
                $this->workspace->returnForFix($artifact, (int) $user->id, $note);
            }
        });

        $items = $this->checklistItems($rejected);
        $labels = array_map(fn (FinalArtifact $a): string => $this->label($a, $items), $rejected);

        $this->notifyMembers($summary, 'final_artifacts_returned_baaf', 'Artefak akhir dikembalikan BAAF',
            'Perbaiki: '.implode(', ', $labels).'. Catatan: '.$note);

        return $labels;
    }

    /**
     * Riwayat verifikasi BAAF atas artefak akhir, terbaru lebih dulu.
     *
     * @return list<ArtifactReviewDecision>
     */
    public function history(User $user): array
    {
        $this->authorize($user);

        $baafIds = DB::table('users')->where('account_type', AccountType::Baaf->value)->pluck('name', 'id')->all();
        $artifacts = FinalArtifact::query()
            ->where(fn ($q) => $q->whereRaw('decision_history @> ?::jsonb', [json_encode([['action' => FinalArtifact::ACTION_BAAF_ACCEPT]])])
                ->orWhereRaw('decision_history @> ?::jsonb', [json_encode([['action' => FinalArtifact::ACTION_RETURN]])]))
            ->orderBy('id')->get()->all();
        $items = $this->checklistItems($artifacts);

        /** @var array<int, list<array{at: CarbonImmutable, action: string, note: ?string, by: int, artifact: FinalArtifact}>> $entries */
        $entries = [];
        foreach ($artifacts as $artifact) {
            foreach ($artifact->decision_history ?? [] as $entry) {
                $action = $entry['action'] ?? null;
                $by = (int) ($entry['by'] ?? 0);
                if (! isset($baafIds[$by]) || ! in_array($action, [FinalArtifact::ACTION_BAAF_ACCEPT, FinalArtifact::ACTION_RETURN], true)) {
                    continue;
                }
                $entries[$artifact->ta_group_id][] = [
                    'at' => CarbonImmutable::parse((string) $entry['at']),
                    'action' => $action,
                    'note' => $entry['note'] ?? null,
                    'by' => $by,
                    'artifact' => $artifact,
                ];
            }
        }

        $decisions = [];
        foreach ($entries as $groupId => $groupEntries) {
            usort($groupEntries, static fn (array $a, array $b): int => $a['at'] <=> $b['at']);
            try {
                $summary = $this->gate->summary($groupId);
            } catch (Throwable) {
                continue;
            }

            foreach ($this->batches($groupEntries) as $batch) {
                $decisions[] = $this->buildDecision($summary, $batch, $items, (string) ($baafIds[end($batch)['by']] ?? 'BAAF'));
            }
        }

        usort($decisions, static fn (ArtifactReviewDecision $a, ArtifactReviewDecision $b): int => $b->decidedAt <=> $a->decidedAt);

        return $decisions;
    }

    public function findDecision(User $user, string $decisionId): ?ArtifactReviewDecision
    {
        foreach ($this->history($user) as $decision) {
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
     * @param  list<int>|null  $groupIds  null = seluruh kelompok
     * @return array<int, list<FinalArtifact>> butir yang menunggu verifikasi BAAF per kelompok
     */
    private function pendingByGroup(?array $groupIds = null): array
    {
        $candidates = FinalArtifact::query()->where('status', 'approved')
            ->when($groupIds !== null, fn ($q) => $q->whereIn('ta_group_id', $groupIds ?: [0]))
            ->distinct()->pluck('ta_group_id')->map(static fn ($id): int => (int) $id)->all();

        if ($candidates === []) {
            return [];
        }

        $byGroup = [];
        foreach (FinalArtifact::query()->whereIn('ta_group_id', $candidates)->orderBy('id')->get() as $artifact) {
            $byGroup[$artifact->ta_group_id][] = $artifact;
        }

        $pending = [];
        foreach ($byGroup as $groupId => $artifacts) {
            $statuses = array_map(static fn (FinalArtifact $a): ArtifactStatus => $a->presentStatus(), $artifacts);
            $blocked = array_intersect(array_map(static fn (ArtifactStatus $s): string => $s->value, $statuses), [
                ArtifactStatus::Uploaded->value, ArtifactStatus::SupervisorReview->value, ArtifactStatus::NeedsFix->value,
            ]);
            $waiting = array_values(array_filter($artifacts, static fn (FinalArtifact $a): bool => $a->presentStatus() === ArtifactStatus::AwaitingBaaf));

            if ($blocked === [] && $waiting !== []) {
                $pending[$groupId] = $waiting;
            }
        }

        ksort($pending);

        return $pending;
    }

    /** @return list<FinalArtifact> */
    private function pendingOrFail(int $groupId): array
    {
        $artifacts = $this->pendingByGroup([$groupId])[$groupId] ?? [];

        if ($artifacts === []) {
            throw RuleViolationException::because([new Reason('artifact_not_pending', 'Artefak kelompok ini tidak lagi menunggu verifikasi BAAF.')]);
        }

        return $artifacts;
    }

    /** @param  list<FinalArtifact>  $artifacts */
    private function buildItem(GroupSummary $summary, array $artifacts): ArtifactVerificationItem
    {
        $items = $this->checklistItems($artifacts);
        $approvedAt = null;
        $approvedBy = null;

        foreach ($artifacts as $artifact) {
            foreach ($artifact->decision_history ?? [] as $entry) {
                if (($entry['action'] ?? null) !== FinalArtifact::ACTION_APPROVE || ! isset($entry['at'])) {
                    continue;
                }
                $at = CarbonImmutable::parse((string) $entry['at']);
                if ($approvedAt === null || $at > $approvedAt) {
                    $approvedAt = $at;
                    $approvedBy = (int) ($entry['by'] ?? 0);
                }
            }
        }

        $members = $this->profile->members($summary);
        $primary = $this->profile->lecturerName($summary, GroupRole::PrimarySupervisor) ?? '—';
        $approverName = $approvedBy !== null ? DB::table('users')->where('id', $approvedBy)->value('name') : null;

        return new ArtifactVerificationItem(
            groupId: $summary->id,
            groupCode: $summary->officialCode,
            studyProgramCode: $this->profile->programCode($summary),
            title: $this->profile->title($summary),
            field: $this->profile->field($summary->id),
            members: $members,
            memberNames: array_values(array_map(static fn (array $m): string => $m['name'], $members)),
            primarySupervisor: $primary,
            secondarySupervisor: $this->profile->lecturerName($summary, GroupRole::SecondarySupervisor),
            approvedByName: $approverName !== null ? (string) $approverName : $primary,
            approvedAt: $approvedAt ?? CarbonImmutable::now(),
            files: array_map(fn (FinalArtifact $a): ArtifactReviewFile => $this->file($a, $items), $artifacts),
        );
    }

    /**
     * @param  list<array{at: CarbonImmutable, action: string, note: ?string, by: int, artifact: FinalArtifact}>  $batch
     * @param  array<int, ChecklistItem>  $items
     */
    private function buildDecision(GroupSummary $summary, array $batch, array $items, string $baafName): ArtifactReviewDecision
    {
        $files = [];
        $marks = [];
        $note = null;

        foreach ($batch as $entry) {
            $file = $this->file($entry['artifact'], $items);
            $files[$file->key] = $file;
            $marks[$file->key] = $entry['action'] === FinalArtifact::ACTION_RETURN ? self::MARK_REJECT : self::MARK_ACCEPT;
            if ($entry['action'] === FinalArtifact::ACTION_RETURN && $entry['note'] !== null) {
                $note = $entry['note'];
            }
        }

        return new ArtifactReviewDecision(
            id: 'baaf-'.$summary->id.'-'.$batch[0]['at']->getTimestamp(),
            groupId: $summary->id,
            groupCode: $summary->officialCode,
            title: $this->profile->title($summary),
            memberNames: array_values(array_map(static fn ($m): string => $m->name, $summary->members)),
            decidedAt: end($batch)['at'],
            approved: ! in_array(self::MARK_REJECT, $marks, true),
            note: $note,
            decidedByName: $baafName,
            files: array_values($files),
            fileMarks: $marks,
        );
    }

    /**
     * @template T of array{at: CarbonImmutable}
     *
     * @param  list<T>  $entries  urut waktu
     * @return list<list<T>>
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
        $content = $artifact->link_url ?? ($artifact->file_id === null ? null : DB::table('files')->where('id', $artifact->file_id)->value('original_name')) ?? '';

        return new ArtifactReviewFile(
            key: ArtifactReviewFile::keyFor($artifact->id),
            artifactId: $artifact->id,
            label: $this->label($artifact, $items),
            content: (string) $content,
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

    private function accountType(User $user): ?AccountType
    {
        $type = $user->account_type;

        return is_string($type) ? AccountType::tryFrom($type) : $type;
    }

    private function notifyMembers(GroupSummary $summary, string $type, string $title, string $body): void
    {
        try {
            $this->notifications->notifyGroup($summary->id, [GroupRole::Member], new NotificationData(
                type: $type, title: $title, body: $body, routeName: 'm2.artifacts.mine', groupId: $summary->id,
                dedupeKey: "$type:{$summary->id}:".now()->format('YmdHi'),
            ));
        } catch (Throwable $e) {
            report($e); // notifikasi tidak boleh menggagalkan verifikasi BAAF
        }
    }
}
