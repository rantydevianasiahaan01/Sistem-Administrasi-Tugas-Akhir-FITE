<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Guidance\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Files\FileRule;
use App\Contracts\Modul1\Files\FileStorageService;
use App\Contracts\Modul1\Files\FileStoreRequest;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Models\User;
use App\Modules\Modul1\Contracts\Workspace\RoomActor;
use App\Modules\Modul1\Features\Guidance\Models\GuidanceForm;
use App\Shared\Support\RequestMemo;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * Formulir/rekap bimbingan per fase per kelompok (FR-M04-07; prototipe v6 langkah 9 & 11). Pembimbing 1 mengunggah;
 * Koordinator TA menyetujui atau meminta revisi (catatan wajib). Mahasiswa dan Pembimbing 2 hanya melihat.
 * Baris lama per mahasiswa (student_id terisi) tetap dibaca untuk kesiapan maju.
 */
final class GuidanceFormService
{
    public const PHASES = ['ta_1', 'ta_2'];

    public function __construct(
        private readonly FileStorageService $files,
        private readonly NotificationService $notifications,
    ) {}

    public static function fileRule(): FileRule
    {
        return new FileRule(['pdf', 'docx'], 10);
    }

    /** @return list<GuidanceForm> */
    public function forGroup(int $groupId): array
    {
        return GuidanceForm::query()->where('ta_group_id', $groupId)->orderBy('phase')->orderBy('student_id')->get()->all();
    }

    public function submit(RoomActor $actor, string $phase, ?UploadedFile $file): GuidanceForm
    {
        if (! $actor->roomOpen()) {
            throw RuleViolationException::because([new Reason('supervisors_not_published', 'Pembimbing belum dipublikasikan.')]);
        }
        if (! $actor->isPrimary()) {
            throw RuleViolationException::because([new Reason('not_primary_supervisor', 'Formulir bimbingan diunggah Pembimbing 1 kelompok.')]);
        }
        if (! in_array($phase, self::PHASES, true)) {
            throw ValidationException::withMessages(['phase' => 'Fase tidak dikenal.']);
        }
        if ($file === null) {
            throw ValidationException::withMessages(['file' => 'File formulir wajib dilampirkan.']);
        }
        $existing = GuidanceForm::query()->where('ta_group_id', $actor->group->id)->where('phase', $phase)
            ->whereNull('student_id')->first();
        if ($existing !== null && $existing->status !== 'revision_requested') {
            throw RuleViolationException::because([new Reason('form_exists', 'Formulir fase ini sudah diunggah dan menunggu atau sudah divalidasi.')]);
        }
        $meta = $this->files->store($file, new FileStoreRequest(uploadedBy: $actor->userId, kind: 'Formulir_'.$phase,
            rule: self::fileRule(), groupId: $actor->group->id));

        $form = $existing ?? new GuidanceForm(['ta_group_id' => $actor->group->id, 'student_id' => null, 'phase' => $phase]);
        $form->forceFill(['file_id' => $meta->id, 'status' => 'pending', 'revision_note' => null, 'validated_by' => null, 'validated_at' => null])->save();

        $coordinators = User::query()->where('account_type', 'coordinator')->where('is_active', true)
            ->where('study_program_id', $actor->group->studyProgramId)->pluck('id')->all();
        $this->notifications->notifyMany(array_map('intval', $coordinators), new NotificationData(
            type: 'guidance_form_submitted', title: 'Formulir bimbingan '.GuidanceForm::phaseLabel($phase)." {$actor->group->name} perlu validasi",
            body: 'Diunggah Pembimbing 1 kelompok.', routeName: 'm1.validasi-dokumen.index', groupId: $actor->group->id));

        return $form;
    }

    public function approve(RoomActor $actor, GuidanceForm $form): void
    {
        $this->decide($actor, $form, true, '');
    }

    public function requestRevision(RoomActor $actor, GuidanceForm $form, string $note): void
    {
        if (trim($note) === '') {
            throw ValidationException::withMessages(['note' => 'Catatan revisi wajib diisi.']);
        }
        $this->decide($actor, $form, false, trim($note));
    }

    public function approvedFor(int $groupId, int $studentId, string $phase): bool
    {
        // Formulir disetujui kelompok sekali per request: [fase][student_id|0] (0 = formulir kelompok).
        $approved = app(RequestMemo::class)->remember("guidance.forms.$groupId", fn () => GuidanceForm::query()
            ->where('ta_group_id', $groupId)->where('status', 'approved')->get(['phase', 'student_id'])
            ->groupBy('phase')->map(fn ($fs) => $fs->pluck('student_id')->map(fn ($id) => (int) $id)->flip()->all())->all());

        return isset($approved[$phase][$studentId]) || isset($approved[$phase][0]);
    }

    private function decide(RoomActor $actor, GuidanceForm $form, bool $ok, string $note): void
    {
        abort_unless($form->ta_group_id === $actor->group->id, 404);
        if (! $actor->isCoordinator()) {
            throw RuleViolationException::because([new Reason('not_coordinator', 'Hanya Koordinator TA yang memvalidasi formulir bimbingan.')]);
        }
        if ($form->status !== 'pending') {
            throw RuleViolationException::because([new Reason('not_pending', 'Formulir ini tidak sedang menunggu validasi.')]);
        }
        $form->forceFill($ok
            ? ['status' => 'approved', 'validated_by' => $actor->userId, 'validated_at' => now(), 'revision_note' => null]
            : ['status' => 'revision_requested', 'validated_by' => $actor->userId, 'validated_at' => now(), 'revision_note' => $note])->save();

        $label = GuidanceForm::phaseLabel($form->phase);
        $data = new NotificationData(type: $ok ? 'guidance_form_approved' : 'guidance_form_revision',
            title: "Formulir bimbingan $label ".($ok ? 'disetujui' : 'perlu revisi'), body: $ok ? 'Disetujui Koordinator TA.' : $note,
            routeName: 'm1.groups.guidance-forms', routeParams: ['group' => $actor->group->id], groupId: $actor->group->id);
        if ($form->student_id !== null) {
            $this->notifications->notify($form->student_id, $data);
        } else {
            $this->notifications->notifyGroup($actor->group->id, [GroupRole::Member, GroupRole::PrimarySupervisor, GroupRole::SecondarySupervisor], $data);
        }
    }
}
