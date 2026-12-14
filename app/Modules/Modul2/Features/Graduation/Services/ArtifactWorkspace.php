<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Graduation\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Models\User;
use App\Modules\Modul2\Features\Graduation\Data\ArtifactRow;
use App\Modules\Modul2\Features\Graduation\Data\ArtifactStage;
use App\Modules\Modul2\Features\Graduation\Data\ArtifactStatus;
use App\Modules\Modul2\Features\Graduation\Data\ChecklistItem;
use App\Modules\Modul2\Features\Graduation\Models\FinalArtifact;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Artefak akhir mahasiswa (F11.1) beserta pemeriksaan pembimbing (F11.2) dan penerimaan BAAF, di final_artifacts.
 *
 * Butir per_student dicari per mahasiswa; butir per_group dipakai bersama satu kelompok (siapa pun anggotanya).
 * Alur: unggah/ganti (status uploaded) → kirim ke pembimbing (riwayat "submit") → disetujui (approved) atau
 * dikembalikan (returned, wajib catatan) → diterima BAAF (riwayat "baaf_accept").
 */
final class ArtifactWorkspace
{
    public function __construct(
        private readonly ArtifactChecklistReader $checklist,
        private readonly NotificationService $notifications,
    ) {}

    /** @return list<ChecklistItem> */
    public function items(GroupSummary $group): array
    {
        return $this->checklist->items($group->studyProgramId, $group->periodId);
    }

    /**
     * @param  list<ChecklistItem>  $items
     * @return list<ArtifactRow>
     */
    public function rows(GroupSummary $group, int $studentId, array $items): array
    {
        $artifacts = $this->artifacts($group->id, $studentId, $items);

        return array_map(function (ChecklistItem $item) use ($artifacts): ArtifactRow {
            $artifact = $artifacts[$item->id] ?? null;

            if ($artifact === null) {
                return new ArtifactRow($item, ArtifactStatus::NotUploaded);
            }

            return new ArtifactRow(
                item: $item,
                status: $artifact->presentStatus(),
                content: $artifact->link_url ?? $this->fileName($artifact->file_id),
                fileId: $artifact->file_id,
                note: $artifact->status === 'returned' ? $artifact->note : null,
            );
        }, $items);
    }

    /** @param  list<ArtifactRow>  $rows */
    public static function stage(array $rows): ArtifactStage
    {
        $statuses = array_map(static fn (ArtifactRow $r): ArtifactStatus => $r->status, array_filter(
            $rows,
            static fn (ArtifactRow $r): bool => $r->item->isRequired || $r->status->hasContent(),
        ));

        if ($statuses === [] || array_filter($statuses, static fn (ArtifactStatus $s): bool => $s->editable()) !== []) {
            return ArtifactStage::Upload;
        }

        return match (true) {
            in_array(ArtifactStatus::SupervisorReview, $statuses, true) => ArtifactStage::Supervisor,
            in_array(ArtifactStatus::AwaitingBaaf, $statuses, true) => ArtifactStage::Baaf,
            default => ArtifactStage::Accepted,
        };
    }

    /** @param  list<ArtifactRow>  $rows */
    public static function uploadedCount(array $rows): int
    {
        return count(array_filter($rows, static fn (ArtifactRow $r): bool => $r->status->hasContent()));
    }

    /**
     * Butir wajib yang belum diunggah atau dikembalikan dan belum diunggah ulang.
     *
     * @param  list<ArtifactRow>  $rows
     */
    public static function missingCount(array $rows): int
    {
        return count(array_filter($rows, static fn (ArtifactRow $r): bool => $r->item->isRequired
            && in_array($r->status, [ArtifactStatus::NotUploaded, ArtifactStatus::NeedsFix], true)));
    }

    /** Simpan berkas (file_id dari FileStorageService) untuk satu butir. */
    public function saveFile(GroupSummary $group, int $studentId, ChecklistItem $item, int $fileId): FinalArtifact
    {
        return $this->save($group, $studentId, $item, ['file_id' => $fileId, 'link_url' => null]);
    }

    /** Simpan tautan (mis. video demo) untuk satu butir bertipe tautan. */
    public function saveLink(GroupSummary $group, int $studentId, ChecklistItem $item, string $url): FinalArtifact
    {
        if (! $item->isLink()) {
            throw RuleViolationException::because([new Reason('artifact_not_link', "{$item->name} harus diunggah sebagai berkas.")]);
        }

        return $this->save($group, $studentId, $item, ['file_id' => null, 'link_url' => $url]);
    }

    /**
     * Kirim semua butir yang sudah diunggah ke Pembimbing 1. Ditolak bila masih ada butir wajib yang kurang.
     *
     * @param  list<ChecklistItem>  $items
     */
    public function submit(GroupSummary $group, int $studentId, array $items): int
    {
        $rows = $this->rows($group, $studentId, $items);
        $missing = self::missingCount($rows);

        if ($items === [] || $missing > 0) {
            throw RuleViolationException::because(
                [new Reason('artifacts_incomplete', $items === [] ? 'Checklist artefak prodi belum dikonfigurasi.' : "Lengkapi $missing item lagi.")],
                'Artefak belum lengkap.',
            );
        }

        $pending = array_filter($this->artifacts($group->id, $studentId, $items), static fn (FinalArtifact $a): bool => $a->presentStatus() === ArtifactStatus::Uploaded);

        if ($pending === []) {
            throw RuleViolationException::because([new Reason('artifacts_already_submitted', 'Artefak sudah dikirim ke pembimbing.')]);
        }

        DB::transaction(function () use ($pending, $studentId): void {
            foreach ($pending as $artifact) {
                $artifact->record(FinalArtifact::ACTION_SUBMIT, $studentId);
                $artifact->save();
            }
        });

        $this->notify($group->id, [GroupRole::PrimarySupervisor], 'final_artifacts_submitted', 'Artefak akhir menunggu persetujuan',
            "Kelompok {$group->officialCode} mengirim artefak akhir untuk diperiksa.");

        return count($pending);
    }

    /** F11.2: Pembimbing menyetujui satu butir yang sudah dikirim. */
    public function approve(FinalArtifact $artifact, int $lecturerId): void
    {
        $this->assertStatus($artifact, ArtifactStatus::SupervisorReview, 'Hanya artefak yang sedang diperiksa pembimbing yang dapat disetujui.');
        $artifact->forceFill(['status' => 'approved', 'note' => null, 'reviewed_by' => $lecturerId, 'reviewed_at' => now()]);
        $artifact->record(FinalArtifact::ACTION_APPROVE, $lecturerId);
        $artifact->save();
    }

    /** F11.2 (AC-F11.2-03): Pembimbing atau BAAF mengembalikan satu butir; catatan wajib. */
    public function returnForFix(FinalArtifact $artifact, int $reviewerId, string $note): void
    {
        if (trim($note) === '') {
            throw RuleViolationException::because([new Reason('note_required', 'Catatan wajib diisi saat mengembalikan artefak.')]);
        }

        if (! in_array($artifact->presentStatus(), [ArtifactStatus::SupervisorReview, ArtifactStatus::AwaitingBaaf], true)) {
            throw RuleViolationException::because([new Reason('artifact_not_in_review', 'Artefak ini tidak sedang diperiksa.')]);
        }

        $artifact->forceFill(['status' => 'returned', 'note' => trim($note), 'reviewed_by' => $reviewerId, 'reviewed_at' => now()]);
        $artifact->record(FinalArtifact::ACTION_RETURN, $reviewerId, trim($note));
        $artifact->save();
    }

    /** BAAF menerima satu butir yang sudah disetujui pembimbing. */
    public function acceptByBaaf(FinalArtifact $artifact, int $baafId): void
    {
        $this->assertStatus($artifact, ArtifactStatus::AwaitingBaaf, 'Hanya artefak yang disetujui pembimbing yang dapat diterima BAAF.');
        $artifact->record(FinalArtifact::ACTION_BAAF_ACCEPT, $baafId);
        $artifact->save();
    }

    /** Lencana menu "Artefak Akhir": 1 bila checklist prodi ada dan mahasiswa masih harus mengunggah atau mengirim. */
    public function needsActionFor(User $user): int
    {
        try {
            $group = app(StudentGroupResolver::class)->for($user);
            if ($group === null) {
                return 0;
            }
            $items = $this->items($group);

            return $items !== [] && self::stage($this->rows($group, $user->id, $items)) === ArtifactStage::Upload ? 1 : 0;
        } catch (Throwable) {
            return 0;
        }
    }

    /** @param  array<string, mixed>  $content */
    private function save(GroupSummary $group, int $studentId, ChecklistItem $item, array $content): FinalArtifact
    {
        return DB::transaction(function () use ($group, $studentId, $item, $content): FinalArtifact {
            $artifact = $this->artifacts($group->id, $studentId, [$item])[$item->id] ?? null;

            if ($artifact !== null && ! $artifact->presentStatus()->editable()) {
                throw RuleViolationException::because([new Reason('artifact_locked', "{$item->name} sudah dikirim dan tidak dapat diganti.")]);
            }

            if ($artifact === null) {
                $artifact = new FinalArtifact(['ta_group_id' => $group->id, 'student_id' => $studentId, 'required_document_id' => $item->id, 'round' => 1]);
                $action = FinalArtifact::ACTION_UPLOAD;
            } else {
                $action = FinalArtifact::ACTION_REPLACE;
                if ($artifact->status === 'returned') {
                    // AC-F11.1-02: hanya butir yang dikembalikan yang berubah, sebagai putaran baru.
                    $artifact->round = $artifact->round + 1;
                    $artifact->note = null;
                    $action = FinalArtifact::ACTION_UPLOAD;
                }
            }

            $artifact->forceFill($content + ['status' => 'uploaded', 'uploaded_at' => now()]);
            $artifact->record($action, $studentId);
            $artifact->save();

            return $artifact;
        });
    }

    /**
     * @param  list<ChecklistItem>  $items
     * @return array<int, FinalArtifact> per required_document_id
     */
    private function artifacts(int $groupId, int $studentId, array $items): array
    {
        if ($items === []) {
            return [];
        }

        $perStudent = array_map(static fn (ChecklistItem $i): int => $i->id, array_filter($items, static fn (ChecklistItem $i): bool => $i->scope === 'per_student'));
        $perGroup = array_map(static fn (ChecklistItem $i): int => $i->id, array_filter($items, static fn (ChecklistItem $i): bool => $i->scope !== 'per_student'));

        return FinalArtifact::query()->where('ta_group_id', $groupId)
            ->where(function ($q) use ($perStudent, $perGroup, $studentId): void {
                $q->where(fn ($s) => $s->whereIn('required_document_id', $perGroup ?: [0]))
                    ->orWhere(fn ($s) => $s->whereIn('required_document_id', $perStudent ?: [0])->where('student_id', $studentId));
            })
            ->orderBy('id')->get()->keyBy('required_document_id')->all();
    }

    private function fileName(?int $fileId): ?string
    {
        return $fileId === null ? null : DB::table('files')->where('id', $fileId)->value('original_name');
    }

    private function assertStatus(FinalArtifact $artifact, ArtifactStatus $expected, string $message): void
    {
        if ($artifact->presentStatus() !== $expected) {
            throw RuleViolationException::because([new Reason('artifact_wrong_status', $message)]);
        }
    }

    /** @param  list<GroupRole>  $roles */
    private function notify(int $groupId, array $roles, string $type, string $title, string $body): void
    {
        try {
            $this->notifications->notifyGroup($groupId, $roles, new NotificationData(
                type: $type, title: $title, body: $body, routeName: 'm2.submissions.queue', groupId: $groupId,
                dedupeKey: "$type:$groupId:".now()->format('YmdHi'),
            ));
        } catch (Throwable $e) {
            report($e); // notifikasi tidak boleh menggagalkan pengiriman artefak
        }
    }
}
