<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Guidance\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Modules\Modul1\Contracts\Workspace\RoomActor;
use App\Modules\Modul1\Features\Guidance\Models\GuidanceSchedule;
use App\Shared\Support\TanggalWib;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Jadwal bimbingan (FR-M04-01, Route API §8.1). Anggota mengajukan ke Pembimbing 1/2; pembimbing tujuan
 * mengonfirmasi, menolak (alasan), atau mengusulkan waktu lain; anggota menerima usulan; pengaju membatalkan
 * selama belum dikonfirmasi. MoM hanya untuk sesi terkonfirmasi (BR-18).
 */
final class ScheduleService
{
    public function __construct(
        private readonly GroupAccessGate $groups,
        private readonly NotificationService $notifications,
    ) {}

    /** @return list<GuidanceSchedule> terbaru dulu */
    public function forGroup(int $groupId): array
    {
        return GuidanceSchedule::query()->where('ta_group_id', $groupId)->orderByDesc('scheduled_at')->get()->all();
    }

    /** @param array{lecturer_id:int|string, scheduled_at:string, mode:string, location_or_link:string, agenda:string} $data */
    public function propose(RoomActor $actor, array $data): GuidanceSchedule
    {
        $this->assertOpen($actor);
        if (! $actor->isStudent()) {
            throw RuleViolationException::because([new Reason('not_member', 'Hanya anggota kelompok yang dapat mengajukan jadwal.')]);
        }
        $lecturers = $this->supervisorIds($actor->group->id);
        $errors = [];
        $lecturerId = (int) ($data['lecturer_id'] ?? 0);
        if (! in_array($lecturerId, $lecturers, true)) {
            $errors['lecturer_id'] = 'Pilih Pembimbing 1 atau Pembimbing 2 kelompok.';
        }
        $at = $this->parseTime($data['scheduled_at'] ?? null);
        if ($at === null) {
            $errors['scheduled_at'] = 'Tanggal dan jam wajib diisi.';
        } elseif ($at->lessThanOrEqualTo(CarbonImmutable::now())) {
            $errors['scheduled_at'] = 'Waktu bimbingan harus di masa depan.';
        }
        if (! in_array($data['mode'] ?? '', ['online', 'offline'], true)) {
            $errors['mode'] = 'Pilih mode Luring atau Daring.';
        }
        foreach (['location_or_link' => 'Tempat atau tautan', 'agenda' => 'Agenda'] as $k => $label) {
            if (trim((string) ($data[$k] ?? '')) === '') {
                $errors[$k] = "$label wajib diisi.";
            }
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $s = GuidanceSchedule::query()->create([
            'ta_group_id' => $actor->group->id, 'requested_by' => $actor->userId, 'lecturer_id' => $lecturerId,
            'scheduled_at' => $at, 'mode' => $data['mode'], 'location_or_link' => trim($data['location_or_link']),
            'agenda' => trim($data['agenda']), 'status' => 'pending',
        ]);
        $this->notifications->notify($lecturerId, $this->note($actor, 'guidance_schedule_requested',
            "Permintaan jadwal bimbingan · {$actor->group->name}", TanggalWib::singkat($at).' · '.$s->agenda));

        return $s;
    }

    public function confirm(RoomActor $actor, GuidanceSchedule $s): void
    {
        $this->respond($actor, $s, function (GuidanceSchedule $s) {
            $s->forceFill(['status' => 'confirmed', 'confirmed_at' => now(), 'reject_reason' => null])->save();
        }, 'guidance_schedule_confirmed', 'Jadwal bimbingan dikonfirmasi');
    }

    public function reject(RoomActor $actor, GuidanceSchedule $s, string $reason): void
    {
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan penolakan wajib diisi.']);
        }
        $this->respond($actor, $s, function (GuidanceSchedule $s) use ($reason) {
            $s->forceFill(['status' => 'rejected', 'reject_reason' => trim($reason)])->save();
        }, 'guidance_schedule_rejected', 'Jadwal bimbingan ditolak', trim($reason));
    }

    public function reschedule(RoomActor $actor, GuidanceSchedule $s, ?string $proposedAt): void
    {
        $at = $this->parseTime($proposedAt);
        if ($at === null || $at->lessThanOrEqualTo(CarbonImmutable::now())) {
            throw ValidationException::withMessages(['proposed_at' => 'Isi waktu usulan di masa depan.']);
        }
        $this->respond($actor, $s, function (GuidanceSchedule $s) use ($at) {
            $s->forceFill(['status' => 'rescheduled', 'proposed_at' => $at])->save();
        }, 'guidance_schedule_rescheduled', 'Pembimbing mengusulkan waktu lain', TanggalWib::singkat($at));
    }

    public function acceptReschedule(RoomActor $actor, GuidanceSchedule $s): void
    {
        $this->assertOwn($actor, $s);
        if (! $actor->isStudent() || $s->status !== 'rescheduled' || $s->proposed_at === null) {
            throw RuleViolationException::because([new Reason('not_rescheduled', 'Tidak ada usulan waktu yang menunggu.')]);
        }
        $s->forceFill(['scheduled_at' => $s->proposed_at, 'proposed_at' => null, 'status' => 'confirmed', 'confirmed_at' => now()])->save();
        $this->notifications->notify($s->lecturer_id, $this->note($actor, 'guidance_schedule_accepted',
            "Usulan waktu diterima · {$actor->group->name}", TanggalWib::singkat($s->scheduled_at)));
    }

    public function cancel(RoomActor $actor, GuidanceSchedule $s): void
    {
        $this->assertOwn($actor, $s);
        if (! $actor->isStudent() || $s->requested_by !== $actor->userId) {
            throw RuleViolationException::because([new Reason('not_requester', 'Hanya anggota pengaju yang dapat membatalkan jadwal.')]);
        }
        if ($s->status !== 'pending') {
            throw RuleViolationException::because([new Reason('already_responded', 'Jadwal yang sudah ditanggapi pembimbing tidak dapat dibatalkan.')]);
        }
        $s->delete();
    }

    /** Sesi terkonfirmasi yang belum punya MoM aktif (untuk unggah MoM). @return list<GuidanceSchedule> */
    public function confirmedWithoutMom(int $groupId): array
    {
        return GuidanceSchedule::query()->where('ta_group_id', $groupId)->where('status', 'confirmed')
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('minutes_of_meetings')
                ->whereColumn('minutes_of_meetings.guidance_schedule_id', 'guidance_schedules.id'))
            ->orderBy('scheduled_at')->get()->all();
    }

    /** Jumlah tindakan per peran untuk lencana. */
    public function pendingFor(RoomActor $actor): int
    {
        $q = GuidanceSchedule::query()->where('ta_group_id', $actor->group->id);

        return match (true) {
            $actor->isStudent() => (clone $q)->where('status', 'rescheduled')->count(),
            $actor->isSupervisor() => (clone $q)->where('status', 'pending')->where('lecturer_id', $actor->userId)->count(),
            default => 0,
        };
    }

    /** @return list<int> */
    public function supervisorIds(int $groupId): array
    {
        $ids = [];
        foreach ($this->groups->summary($groupId)->lecturers as $l) {
            if (in_array($l->role->value, ['primary_supervisor', 'secondary_supervisor'], true)) {
                $ids[] = $l->lecturerId;
            }
        }

        return $ids;
    }

    private function respond(RoomActor $actor, GuidanceSchedule $s, callable $change, string $type, string $title, string $body = ''): void
    {
        $this->assertOwn($actor, $s);
        if (! $actor->isSupervisor() || $s->lecturer_id !== $actor->userId) {
            throw RuleViolationException::because([new Reason('not_target_lecturer', 'Hanya pembimbing tujuan yang dapat menanggapi jadwal ini.')]);
        }
        if ($s->status !== 'pending') {
            throw RuleViolationException::because([new Reason('already_responded', 'Jadwal ini sudah ditanggapi.')]);
        }
        $change($s);
        $this->notifications->notifyGroup($actor->group->id, [GroupRole::Member], $this->note($actor, $type, $title,
            $body !== '' ? $body : TanggalWib::singkat($s->scheduled_at).' · '.$s->agenda));
    }

    private function assertOpen(RoomActor $actor): void
    {
        if (! $actor->roomOpen()) {
            throw RuleViolationException::because([new Reason('supervisors_not_published', 'Pembimbing belum dipublikasikan.')]);
        }
    }

    private function assertOwn(RoomActor $actor, GuidanceSchedule $s): void
    {
        abort_unless($s->ta_group_id === $actor->group->id, 404);
        $this->assertOpen($actor);
    }

    private function parseTime(?string $v): ?CarbonImmutable
    {
        if ($v === null || trim($v) === '') {
            return null;
        }
        try {
            return CarbonImmutable::parse($v, 'Asia/Jakarta')->utc(); // isian form dalam WIB, disimpan UTC
        } catch (\Throwable) {
            return null;
        }
    }

    private function note(RoomActor $actor, string $type, string $title, string $body): NotificationData
    {
        return new NotificationData(type: $type, title: $title, body: $body, routeName: 'm1.groups.sessions',
            routeParams: ['group' => $actor->group->id], groupId: $actor->group->id);
    }
}
