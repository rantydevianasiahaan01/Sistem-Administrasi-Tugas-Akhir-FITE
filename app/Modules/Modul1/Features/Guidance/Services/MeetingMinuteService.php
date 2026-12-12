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
use App\Modules\Modul1\Contracts\Workspace\RoomActor;
use App\Modules\Modul1\Features\Guidance\Models\ActionItem;
use App\Modules\Modul1\Features\Guidance\Models\GuidanceSchedule;
use App\Modules\Modul1\Features\Guidance\Models\MeetingMinute;
use App\Modules\Modul1\Features\Guidance\Models\MomAttendance;
use App\Modules\Modul1\Features\Guidance\Models\MomFeedback;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * MoM per sesi (FR-M04-02/-03/-04, Route API §8.2).
 * - Anggota mengunggah Form MoM terisi + data sesi untuk jadwal terkonfirmasi (satu MoM per jadwal, BR-18).
 *   Tanggal tidak boleh di masa depan atau lebih dari 7 hari lalu (AS-08); jam selesai > mulai; ≥ 1 anggota hadir;
 *   ≥ 1 dosen narasumber; maks. 3 rencana tindak lanjut.
 * - Validasi berjenjang (prototipe v6, langkah 9): Pembimbing Utama menyetujui (→ pending_coordinator) atau mengembalikan
 *   (catatan wajib); lalu Koordinator TA memvalidasi (→ approved, terkunci, + feedback opsional) atau mengembalikan.
 *   Anggota mengunggah ulang MoM yang dikembalikan; MoM kembali ke Pembimbing Utama.
 * - Bimbingan valid hanya dihitung dari MoM `approved` (sudah divalidasi Koordinator).
 * - Koordinator membatalkan MoM tervalidasi (alasan wajib); MoM batal tidak dihitung bimbingan valid.
 */
final class MeetingMinuteService
{
    public const MAX_ACTIONS = 3;

    public const MAX_BACKDATE_DAYS = 7;

    public function __construct(
        private readonly FileStorageService $files,
        private readonly NotificationService $notifications,
        private readonly GuidanceCalendar $calendar,
        private readonly ScheduleService $schedules,
    ) {}

    /** @return list<MeetingMinute> terbaru dulu, dengan kehadiran dan action item */
    public function forGroup(int $groupId): array
    {
        return MeetingMinute::query()->with(['attendances', 'actionItems', 'schedule', 'feedbacks'])
            ->where('ta_group_id', $groupId)->orderByDesc('meeting_date')->orderByDesc('sequence_number')->get()->all();
    }

    public static function fileRule(): FileRule
    {
        return new FileRule(['pdf', 'docx'], 10);
    }

    /**
     * @param array{guidance_schedule_id:int|string, meeting_date:string, start_time:string, end_time:string, place_mode:string,
     *              attendances: array<int|string,string>, lecturers: list<int|string>, actions?: list<string>} $data
     */
    public function submit(RoomActor $actor, array $data, ?UploadedFile $file, ?MeetingMinute $resubmit = null): MeetingMinute
    {
        if (! $actor->roomOpen()) {
            throw RuleViolationException::because([new Reason('supervisors_not_published', 'Pembimbing belum dipublikasikan.')]);
        }
        if (! $actor->isStudent()) {
            throw RuleViolationException::because([new Reason('not_member', 'Hanya anggota kelompok yang dapat mengunggah MoM.')]);
        }
        $groupId = $actor->group->id;

        if ($resubmit !== null) {
            abort_unless($resubmit->ta_group_id === $groupId, 404);
            if ($resubmit->status !== 'returned') {
                throw RuleViolationException::because([new Reason('mom_locked', 'MoM hanya dapat diunggah ulang bila dikembalikan Pembimbing Utama.')]);
            }
            $schedule = $resubmit->schedule;
        } else {
            $schedule = GuidanceSchedule::query()->where('ta_group_id', $groupId)->find((int) ($data['guidance_schedule_id'] ?? 0));
            if ($schedule === null || $schedule->status !== 'confirmed') {
                throw RuleViolationException::because([new Reason('session_not_confirmed', 'Sesi belum dikonfirmasi pembimbing. Ajukan jadwal dan tunggu konfirmasi sebelum mengunggah MoM.')]);
            }
            if (MeetingMinute::query()->where('guidance_schedule_id', $schedule->id)->exists()) {
                throw RuleViolationException::because([new Reason('mom_exists', 'Sesi ini sudah punya MoM.')]);
            }
        }

        $memberIds = array_map(fn ($m) => $m->studentId, $actor->group->members);
        $lecturerIds = $this->schedules->supervisorIds($groupId);
        [$date, $attend, $lects, $actions] = $this->validated($data, $file, $memberIds, $lecturerIds, $resubmit === null);

        return DB::transaction(function () use ($actor, $data, $file, $resubmit, $schedule, $date, $attend, $lects, $actions, $groupId) {
            $fileId = $file !== null
                ? $this->files->store($file, new FileStoreRequest(uploadedBy: $actor->userId, kind: 'Bimbingan_MoM', rule: self::fileRule(), groupId: $groupId))->id
                : $resubmit?->file_id;

            $fields = [
                'meeting_date' => $date->toDateString(), 'start_time' => $data['start_time'], 'end_time' => $data['end_time'],
                'place_mode' => trim($data['place_mode']), 'file_id' => $fileId, 'status' => 'pending', 'submitted_by' => $actor->userId,
                'return_note' => null, 'returned_by_coordinator' => false, 'approved_by' => null, 'approved_at' => null,
            ];
            if ($resubmit !== null) {
                $mom = $resubmit;
                $mom->forceFill($fields)->save();
                $mom->attendances()->delete();
                $mom->actionItems()->delete();
            } else {
                // Kunci per kelompok selama transaksi agar #sekuens tidak bentrok (FOR UPDATE tidak boleh dengan MAX).
                DB::select('select pg_advisory_xact_lock(?, ?)', [4204, $groupId]);
                $seq = (int) MeetingMinute::query()->where('ta_group_id', $groupId)->max('sequence_number') + 1;
                $mom = MeetingMinute::query()->create($fields + [
                    'ta_group_id' => $groupId, 'guidance_schedule_id' => $schedule->id,
                    'week_number' => $this->calendar->weekOf($actor->group, $date), 'sequence_number' => $seq,
                ]);
            }
            foreach ($attend as $userId => $status) {
                MomAttendance::query()->create(['mom_id' => $mom->id, 'user_id' => $userId, 'participant_type' => 'member', 'attendance_status' => $status]);
            }
            foreach ($lects as $userId) {
                MomAttendance::query()->create(['mom_id' => $mom->id, 'user_id' => $userId, 'participant_type' => 'lecturer', 'attendance_status' => 'present']);
            }
            foreach ($actions as $a) {
                ActionItem::query()->create(['mom_id' => $mom->id, 'description' => $a]);
            }

            $primary = $actor->group->lecturers;
            foreach ($primary as $l) {
                if ($l->role->value === 'primary_supervisor') {
                    $this->notifications->notify($l->lecturerId, $this->note($actor, 'mom_submitted',
                        "MoM {$mom->code()} menunggu persetujuan", "{$actor->group->name} mengunggah Form MoM."));
                }
            }

            return $mom->load(['attendances', 'actionItems']);
        });
    }

    /** Pembimbing Utama menyetujui MoM; MoM diteruskan ke Koordinator TA untuk divalidasi. */
    public function approve(RoomActor $actor, MeetingMinute $mom): void
    {
        $this->assertPrimaryPending($actor, $mom);
        $mom->forceFill(['status' => 'pending_coordinator', 'approved_by' => $actor->userId, 'approved_at' => now(), 'return_note' => null,
            'returned_by_coordinator' => false])->save();
        $this->notifications->notifyGroup($actor->group->id, [GroupRole::Member], $this->note($actor, 'mom_approved',
            "MoM {$mom->code()} disetujui Pembimbing 1", 'Menunggu validasi Koordinator TA.'));
        $this->notifications->notifyGroup($actor->group->id, [GroupRole::Coordinator], $this->note($actor, 'mom_pending_validation',
            "MoM {$mom->code()} {$actor->group->name} menunggu validasi", 'Sudah disetujui Pembimbing 1.'));
    }

    public function return(RoomActor $actor, MeetingMinute $mom, string $note): void
    {
        if (trim($note) === '') {
            throw ValidationException::withMessages(['note' => 'Catatan wajib diisi.']);
        }
        $this->assertPrimaryPending($actor, $mom);
        $mom->forceFill(['status' => 'returned', 'return_note' => trim($note), 'returned_by_coordinator' => false])->save();
        $this->notifications->notifyGroup($actor->group->id, [GroupRole::Member], $this->note($actor, 'mom_returned',
            "MoM {$mom->code()} dikembalikan", trim($note)));
    }

    /**
     * Koordinator TA memvalidasi MoM yang sudah disetujui Pembimbing 1 (→ approved, terkunci). Feedback opsional:
     * isi keduanya (tipe dan isi) atau kosongkan keduanya. Anggota yang hadir mendapat +1 bimbingan valid.
     */
    public function validate(RoomActor $actor, MeetingMinute $mom, ?string $type = null, ?string $content = null): void
    {
        $this->assertCoordinatorPending($actor, $mom);
        $fb = $this->feedbackInput($type, $content, false);
        DB::transaction(function () use ($actor, $mom, $fb) {
            $mom->forceFill(['status' => 'approved', 'validated_by' => $actor->userId, 'validated_at' => now()])->save();
            if ($fb !== null) {
                MomFeedback::query()->create(['mom_id' => $mom->id, 'coordinator_id' => $actor->userId] + $fb);
            }
        });
        $body = $fb !== null ? 'Feedback '.MomFeedback::TYPES[$fb['type']].': '.mb_substr($fb['content'], 0, 200) : 'Bimbingan valid bertambah untuk anggota yang hadir.';
        $this->notifications->notifyGroup($actor->group->id, [GroupRole::Member, GroupRole::PrimarySupervisor, GroupRole::SecondarySupervisor],
            $this->note($actor, 'mom_validated', "MoM {$mom->code()} divalidasi Koordinator TA", $body));
    }

    /** Koordinator TA mengembalikan MoM yang menunggu validasi; kelompok mengunggah ulang dan MoM kembali ke Pembimbing 1. */
    public function returnByCoordinator(RoomActor $actor, MeetingMinute $mom, string $note): void
    {
        if (trim($note) === '') {
            throw ValidationException::withMessages(['note' => 'Catatan wajib diisi.']);
        }
        $this->assertCoordinatorPending($actor, $mom);
        $mom->forceFill(['status' => 'returned', 'return_note' => trim($note), 'returned_by_coordinator' => true])->save();
        $this->notifications->notifyGroup($actor->group->id, [GroupRole::Member, GroupRole::PrimarySupervisor], $this->note($actor, 'mom_returned',
            "MoM {$mom->code()} dikembalikan Koordinator TA", trim($note)));
    }

    /** Feedback tambahan Koordinator TA untuk MoM yang sudah divalidasi (tipe dan isi wajib). */
    public function feedback(RoomActor $actor, MeetingMinute $mom, string $type, string $content): MomFeedback
    {
        abort_unless($mom->ta_group_id === $actor->group->id, 404);
        if (! $actor->isCoordinator()) {
            throw RuleViolationException::because([new Reason('not_coordinator', 'Hanya Koordinator TA yang memberi feedback MoM.')]);
        }
        if (! in_array($mom->status, ['pending_coordinator', 'approved'], true)) {
            throw RuleViolationException::because([new Reason('not_validatable', 'Feedback hanya untuk MoM yang sudah disetujui pembimbing.')]);
        }
        $fb = $this->feedbackInput($type, $content, true);
        $row = MomFeedback::query()->create(['mom_id' => $mom->id, 'coordinator_id' => $actor->userId] + $fb);
        $this->notifications->notifyGroup($actor->group->id, [GroupRole::Member, GroupRole::PrimarySupervisor, GroupRole::SecondarySupervisor],
            $this->note($actor, 'mom_feedback', 'Feedback '.MomFeedback::TYPES[$fb['type']]." · MoM {$mom->code()}", mb_substr($fb['content'], 0, 200)));

        return $row;
    }

    public function cancel(RoomActor $actor, MeetingMinute $mom, string $reason): void
    {
        abort_unless($mom->ta_group_id === $actor->group->id, 404);
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan pembatalan wajib diisi.']);
        }
        if (! $actor->isCoordinator()) {
            throw RuleViolationException::because([new Reason('not_coordinator', 'Hanya Koordinator TA prodi yang dapat membatalkan MoM.')]);
        }
        if ($mom->status !== 'approved') {
            throw RuleViolationException::because([new Reason('not_approved', 'Hanya MoM yang sudah divalidasi yang dapat dibatalkan.')]);
        }
        $mom->forceFill(['status' => 'cancelled', 'cancelled_by' => $actor->userId, 'cancel_reason' => trim($reason)])->save();
        $this->notifications->notifyGroup($actor->group->id, [GroupRole::Member, GroupRole::PrimarySupervisor, GroupRole::SecondarySupervisor],
            $this->note($actor, 'mom_cancelled', "MoM {$mom->code()} dibatalkan Koordinator", trim($reason)));
    }

    /** Tandai action item selesai/terbuka (anggota, FR-M04-04 AC1). */
    public function toggleAction(RoomActor $actor, ActionItem $item, bool $done): void
    {
        $mom = MeetingMinute::query()->findOrFail($item->mom_id);
        abort_unless($mom->ta_group_id === $actor->group->id && $actor->isStudent(), 403);
        $item->forceFill(['status' => $done ? 'done' : 'open', 'completed_at' => $done ? now() : null])->save();
    }

    public function pendingFor(RoomActor $actor): int
    {
        $q = MeetingMinute::query()->where('ta_group_id', $actor->group->id);

        return match (true) {
            $actor->isStudent() => (clone $q)->where('status', 'returned')->count() + count($this->schedules->confirmedWithoutMom($actor->group->id)),
            $actor->isPrimary() => (clone $q)->where('status', 'pending')->count(),
            $actor->isCoordinator() => (clone $q)->where('status', 'pending_coordinator')->count(),
            default => 0,
        };
    }

    /**
     * @param  list<int>  $memberIds
     * @param  list<int>  $lecturerIds
     * @return array{0: CarbonImmutable, 1: array<int,string>, 2: list<int>, 3: list<string>}
     */
    private function validated(array $data, ?UploadedFile $file, array $memberIds, array $lecturerIds, bool $fileRequired): array
    {
        $errors = [];
        $today = CarbonImmutable::now('Asia/Jakarta')->startOfDay();
        try {
            $date = CarbonImmutable::parse((string) ($data['meeting_date'] ?? ''), 'Asia/Jakarta')->startOfDay();
        } catch (\Throwable) {
            $date = null;
        }
        if ($date === null || trim((string) ($data['meeting_date'] ?? '')) === '') {
            $errors['meeting_date'] = 'Tanggal sesi wajib diisi.';
            $date = $today;
        } elseif ($date->greaterThan($today)) {
            $errors['meeting_date'] = 'Tanggal sesi tidak boleh di masa depan.';
        } elseif ($date->lessThan($today->subDays(self::MAX_BACKDATE_DAYS))) {
            $errors['meeting_date'] = 'MoM paling lama diunggah 7 hari setelah sesi.';
        }
        $start = (string) ($data['start_time'] ?? '');
        $end = (string) ($data['end_time'] ?? '');
        if (! preg_match('/^\d{2}:\d{2}/', $start)) {
            $errors['start_time'] = 'Jam mulai wajib diisi.';
        }
        if (! preg_match('/^\d{2}:\d{2}/', $end) || $end <= $start) {
            $errors['end_time'] = 'Jam selesai harus setelah jam mulai.';
        }
        if (trim((string) ($data['place_mode'] ?? '')) === '') {
            $errors['place_mode'] = 'Tempat / mode wajib diisi.';
        }
        $attend = [];
        foreach ($memberIds as $id) {
            $v = (string) ($data['attendances'][$id] ?? 'present');
            $attend[$id] = in_array($v, ['present', 'excused', 'absent'], true) ? $v : 'present';
        }
        if (! in_array('present', $attend, true)) {
            $errors['attendances'] = 'Minimal satu anggota hadir.';
        }
        $lects = array_values(array_intersect(array_map('intval', (array) ($data['lecturers'] ?? [])), $lecturerIds));
        if ($lects === []) {
            $errors['lecturers'] = 'Pilih minimal satu dosen narasumber.';
        }
        $actions = array_values(array_filter(array_map(fn ($a) => trim((string) $a), (array) ($data['actions'] ?? [])), fn ($a) => $a !== ''));
        if (count($actions) > self::MAX_ACTIONS) {
            $errors['actions'] = 'Rencana tindak lanjut maksimal 3.';
        }
        if ($file === null && $fileRequired) {
            $errors['file'] = 'File Form MoM terisi wajib dilampirkan.';
        } elseif ($file !== null) {
            try {
                $this->files->validate($file, self::fileRule());
            } catch (ValidationException $e) {
                $errors['file'] = collect($e->errors())->flatten()->first() ?? 'File tidak valid.';
            }
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return [$date, $attend, $lects, array_map(fn ($a) => mb_substr($a, 0, 255), $actions)];
    }

    private function assertPrimaryPending(RoomActor $actor, MeetingMinute $mom): void
    {
        abort_unless($mom->ta_group_id === $actor->group->id, 404);
        if (! $actor->isPrimary()) {
            throw RuleViolationException::because([new Reason('not_primary_supervisor', 'Hanya Pembimbing Utama yang dapat menyetujui atau mengembalikan MoM.')]);
        }
        if ($mom->status !== 'pending') {
            throw RuleViolationException::because([new Reason('not_pending', 'MoM ini tidak sedang menunggu persetujuan.')]);
        }
    }

    private function assertCoordinatorPending(RoomActor $actor, MeetingMinute $mom): void
    {
        abort_unless($mom->ta_group_id === $actor->group->id, 404);
        if (! $actor->isCoordinator()) {
            throw RuleViolationException::because([new Reason('not_coordinator', 'Hanya Koordinator TA prodi yang memvalidasi MoM.')]);
        }
        if ($mom->status !== 'pending_coordinator') {
            throw RuleViolationException::because([new Reason('not_pending_validation', 'MoM ini tidak sedang menunggu validasi Koordinator.')]);
        }
    }

    /** @return array{type:string, content:string}|null */
    private function feedbackInput(?string $type, ?string $content, bool $required): ?array
    {
        $type = trim((string) $type);
        $clean = trim(strip_tags((string) $content));
        if (! $required && $type === '' && $clean === '') {
            return null;
        }
        $errors = [];
        if (! array_key_exists($type, MomFeedback::TYPES)) {
            $errors['fbType'] = $required ? 'Pilih jenis umpan balik.' : 'Lengkapi jenis dan isi umpan balik, atau kosongkan keduanya.';
        }
        if ($clean === '') {
            $errors['fbContent'] = $required ? 'Isi umpan balik wajib diisi.' : 'Lengkapi jenis dan isi umpan balik, atau kosongkan keduanya.';
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return ['type' => $type, 'content' => mb_substr($clean, 0, 2000)];
    }

    private function note(RoomActor $actor, string $type, string $title, string $body): NotificationData
    {
        return new NotificationData(type: $type, title: $title, body: $body, routeName: 'm1.groups.moms',
            routeParams: ['group' => $actor->group->id], groupId: $actor->group->id);
    }
}
