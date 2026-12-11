<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\WeeklyReports\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Configuration\ConfigurationReader;
use App\Contracts\Modul1\Files\FileRule;
use App\Contracts\Modul1\Files\FileStorageService;
use App\Contracts\Modul1\Files\FileStoreRequest;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Modules\Modul1\Contracts\Grouping\GroupReader;
use App\Modules\Modul1\Contracts\Guidance\GuidanceProgressReader;
use App\Modules\Modul1\Contracts\Workspace\RoomActor;
use App\Modules\Modul1\Features\WeeklyReports\Models\LaFeedback;
use App\Modules\Modul1\Features\WeeklyReports\Models\WeeklyReport;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * LA mingguan (FR-M04-12/-13/-06/-14, Route API §8.4).
 * - Anggota mengunggah Form LA terisi per minggu; lewat tenggat tetap diterima dengan label Terlambat (BR-40).
 *   409 bila LA minggu itu sudah ada (kecuali dikembalikan/dibatalkan → unggah ulang pada baris yang sama).
 * - Pembimbing Utama menyetujui (mengunci) atau mengembalikan (catatan wajib).
 * - Koordinator membatalkan (alasan wajib) dan memberi feedback (Evaluasi/Arahan/Catatan Perkembangan, terenkripsi).
 */
final class WeeklyReportService
{
    private const DAYS = ['mon' => 0, 'tue' => 1, 'wed' => 2, 'thu' => 3, 'fri' => 4, 'sat' => 5, 'sun' => 6];

    public const DAY_LABEL = ['mon' => 'Senin', 'tue' => 'Selasa', 'wed' => 'Rabu', 'thu' => 'Kamis', 'fri' => 'Jumat', 'sat' => 'Sabtu', 'sun' => 'Minggu'];

    public function __construct(
        private readonly PeriodReader $periods,
        private readonly ConfigurationReader $config,
        private readonly FileStorageService $files,
        private readonly NotificationService $notifications,
        private readonly GuidanceProgressReader $guidance,
    ) {}

    public static function fileRule(): FileRule
    {
        return new FileRule(['pdf', 'docx'], 10);
    }

    public function periodStart(GroupSummary $group): CarbonImmutable
    {
        $p = $this->periods->find($group->periodId);

        return $p !== null ? CarbonImmutable::instance($p->startDate)->setTimezone('Asia/Jakarta')->startOfDay()
            : CarbonImmutable::now('Asia/Jakarta')->startOfYear();
    }

    public function currentWeek(GroupSummary $group): int
    {
        $days = (int) $this->periodStart($group)->diffInDays(CarbonImmutable::now('Asia/Jakarta')->startOfDay(), false);

        return max(1, intdiv(max(0, $days), 7) + 1);
    }

    /**
     * Minggu LA pertama = minggu saat pembimbing dipublikasikan (bimbingan aktif). Minggu sebelum kelompok
     * dibimbing tidak ditagih LA. Data lama tanpa waktu publikasi tetap mulai minggu ke-1.
     */
    public function firstWeek(GroupSummary $group): int
    {
        $published = app(GroupReader::class)->supervisorsPublishedAt($group->id);
        if ($published === null) {
            return 1;
        }
        $at = CarbonImmutable::instance($published)->setTimezone('Asia/Jakarta')->startOfDay();
        $days = (int) $this->periodStart($group)->diffInDays($at, false);

        return min($this->currentWeek($group), max(1, intdiv(max(0, $days), 7) + 1));
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    public function weekRange(GroupSummary $group, int $week): array
    {
        $start = $this->periodStart($group)->addDays(($week - 1) * 7);

        return [$start, $start->addDays(6)];
    }

    /** @return array{day:string, time:string} tenggat dari parameter prodi (la_deadline) */
    public function deadlineSetting(int $groupId): array
    {
        try {
            $p = $this->config->snapshotForGroup($groupId)->parameters['la_deadline'] ?? [];
        } catch (Throwable) {
            $p = [];
        }
        $day = isset($p['day'], self::DAYS[$p['day']]) ? $p['day'] : 'fri';
        $time = isset($p['time']) && preg_match('/^\d{2}:\d{2}$/', (string) $p['time']) ? (string) $p['time'] : '23:59';

        return ['day' => $day, 'time' => $time];
    }

    public function deadline(GroupSummary $group, int $week): CarbonImmutable
    {
        $s = $this->deadlineSetting($group->id);
        [$h, $m] = array_map('intval', explode(':', $s['time']));

        return $this->weekRange($group, $week)[0]->addDays(self::DAYS[$s['day']])->setTime($h, $m, 59);
    }

    /** Konteks pengisian (Route API GET weekly-reports/context): perioda, tenggat, MoM disetujui minggu itu. */
    public function context(GroupSummary $group, int $week): array
    {
        [$from, $to] = $this->weekRange($group, $week);

        return ['week' => $week, 'from' => $from, 'to' => $to, 'deadline' => $this->deadline($group, $week),
            'moms' => $this->guidance->approvedMomCodes($group->id, $week)];
    }

    /** @return array<int, WeeklyReport> week => LA */
    public function forGroup(int $groupId): array
    {
        return WeeklyReport::query()->with('feedbacks')->where('ta_group_id', $groupId)->get()->keyBy('week_number')->all();
    }

    public function submit(RoomActor $actor, int $week, ?UploadedFile $file): WeeklyReport
    {
        if (! $actor->roomOpen()) {
            throw RuleViolationException::because([new Reason('supervisors_not_published', 'Pembimbing belum dipublikasikan.')]);
        }
        if (! $actor->isStudent()) {
            throw RuleViolationException::because([new Reason('not_member', 'Hanya anggota kelompok yang mengunggah LA.')]);
        }
        $group = $actor->group;
        if ($week < 1 || $week > $this->currentWeek($group)) {
            throw ValidationException::withMessages(['week' => 'LA hanya untuk minggu yang sudah berjalan.']);
        }
        if ($file === null) {
            throw ValidationException::withMessages(['file' => 'File Form LA terisi wajib dilampirkan.']);
        }
        $existing = WeeklyReport::query()->where('ta_group_id', $group->id)->where('week_number', $week)->first();
        if ($existing === null && $week < $this->firstWeek($group)) {
            throw ValidationException::withMessages(['week' => 'Minggu ini sebelum bimbingan aktif; LA dimulai dari minggu pembimbing dipublikasikan.']);
        }
        if ($existing !== null && ! in_array($existing->status, ['returned', 'cancelled'], true)) {
            throw RuleViolationException::because([new Reason('la_exists', 'LA minggu ini sudah ada.')]);
        }
        $meta = $this->files->store($file, new FileStoreRequest(uploadedBy: $actor->userId, kind: 'Bimbingan_LA_M'.$week,
            rule: self::fileRule(), groupId: $group->id));
        [$from, $to] = $this->weekRange($group, $week);
        $late = CarbonImmutable::now('Asia/Jakarta')->greaterThan($this->deadline($group, $week));

        $la = $existing ?? new WeeklyReport(['ta_group_id' => $group->id, 'week_number' => $week]);
        $la->forceFill([
            'period_start' => $from->toDateString(), 'period_end' => $to->toDateString(), 'file_id' => $meta->id, 'status' => 'pending',
            'is_late' => $late, 'submitted_by' => $actor->userId, 'submitted_at' => now(), 'approved_by' => null, 'approved_at' => null,
            'validated_by' => null, 'validated_at' => null, 'returned_by_coordinator' => false, 'return_note' => null, 'cancelled_by' => null, 'cancel_reason' => null,
        ])->save();
        $this->notifications->notifyGroup($group->id, [GroupRole::PrimarySupervisor], $this->note($actor, 'la_submitted',
            "LA minggu ke-$week {$group->name} menunggu persetujuan", $late ? 'Diunggah setelah tenggat (Terlambat).' : 'Diunggah sebelum tenggat.'));

        return $la;
    }

    /** Pembimbing Utama menyetujui LA; LA diteruskan ke Koordinator TA untuk divalidasi (prototipe v6). */
    public function approve(RoomActor $actor, WeeklyReport $la): void
    {
        $this->assertPrimaryPending($actor, $la);
        $la->forceFill(['status' => 'pending_coordinator', 'approved_by' => $actor->userId, 'approved_at' => now(), 'return_note' => null,
            'returned_by_coordinator' => false])->save();
        $this->notifications->notifyGroup($actor->group->id, [GroupRole::Member], $this->note($actor, 'la_approved',
            "LA minggu ke-{$la->week_number} disetujui Pembimbing 1", 'Menunggu validasi Koordinator TA.'));
        $this->notifications->notifyGroup($actor->group->id, [GroupRole::Coordinator], $this->note($actor, 'la_pending_validation',
            "LA minggu ke-{$la->week_number} {$actor->group->name} menunggu validasi", 'Sudah disetujui Pembimbing 1.'));
    }

    /** Koordinator TA memvalidasi LA yang sudah disetujui Pembimbing 1 (→ approved, terkunci). Tanpa feedback. */
    public function validate(RoomActor $actor, WeeklyReport $la): void
    {
        $this->assertCoordinatorPending($actor, $la);
        $la->forceFill(['status' => 'approved', 'validated_by' => $actor->userId, 'validated_at' => now()])->save();
        $this->notifications->notifyGroup($actor->group->id, [GroupRole::Member], $this->note($actor, 'la_validated',
            "LA minggu ke-{$la->week_number} divalidasi Koordinator TA", 'LA terkunci.'));
    }

    /** Koordinator TA mengembalikan LA yang menunggu validasi; kelompok mengunggah ulang dan LA kembali ke Pembimbing 1. */
    public function returnByCoordinator(RoomActor $actor, WeeklyReport $la, string $note): void
    {
        if (trim($note) === '') {
            throw ValidationException::withMessages(['note' => 'Catatan wajib diisi.']);
        }
        $this->assertCoordinatorPending($actor, $la);
        $la->forceFill(['status' => 'returned', 'return_note' => trim($note), 'returned_by_coordinator' => true])->save();
        $this->notifications->notifyGroup($actor->group->id, [GroupRole::Member, GroupRole::PrimarySupervisor], $this->note($actor, 'la_returned',
            "LA minggu ke-{$la->week_number} dikembalikan Koordinator TA", trim($note)));
    }

    public function return(RoomActor $actor, WeeklyReport $la, string $note): void
    {
        if (trim($note) === '') {
            throw ValidationException::withMessages(['note' => 'Catatan wajib diisi.']);
        }
        $this->assertPrimaryPending($actor, $la);
        $la->forceFill(['status' => 'returned', 'return_note' => trim($note), 'returned_by_coordinator' => false])->save();
        $this->notifications->notifyGroup($actor->group->id, [GroupRole::Member], $this->note($actor, 'la_returned',
            "LA minggu ke-{$la->week_number} dikembalikan", trim($note)));
    }

    public function cancel(RoomActor $actor, WeeklyReport $la, string $reason): void
    {
        abort_unless($la->ta_group_id === $actor->group->id, 404);
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan pembatalan wajib diisi.']);
        }
        if (! $actor->isCoordinator()) {
            throw RuleViolationException::because([new Reason('not_coordinator', 'Hanya Koordinator TA yang dapat membatalkan LA.')]);
        }
        if (! in_array($la->status, ['pending', 'pending_coordinator', 'approved'], true)) {
            throw RuleViolationException::because([new Reason('not_cancellable', 'LA ini tidak dapat dibatalkan.')]);
        }
        $la->forceFill(['status' => 'cancelled', 'cancelled_by' => $actor->userId, 'cancel_reason' => trim($reason)])->save();
        $this->notifications->notifyGroup($actor->group->id, [GroupRole::Member], $this->note($actor, 'la_cancelled',
            "LA minggu ke-{$la->week_number} dibatalkan Koordinator", trim($reason).' Silakan unggah ulang.'));
    }

    public function feedback(RoomActor $actor, WeeklyReport $la, string $type, string $content): LaFeedback
    {
        abort_unless($la->ta_group_id === $actor->group->id, 404);
        if (! $actor->isCoordinator()) {
            throw RuleViolationException::because([new Reason('not_coordinator', 'Hanya Koordinator TA yang memberi feedback LA.')]);
        }
        $clean = trim(strip_tags($content));
        $errors = [];
        if (! array_key_exists($type, LaFeedback::TYPES)) {
            $errors['type'] = 'Pilih tipe feedback.';
        }
        if ($clean === '') {
            $errors['content'] = 'Isi feedback wajib diisi.';
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
        $fb = LaFeedback::query()->create(['weekly_activity_report_id' => $la->id, 'coordinator_id' => $actor->userId, 'type' => $type, 'content' => mb_substr($clean, 0, 2000)]);
        $this->notifications->notifyGroup($actor->group->id, [GroupRole::Member, GroupRole::PrimarySupervisor, GroupRole::SecondarySupervisor],
            $this->note($actor, 'la_feedback', 'Feedback '.LaFeedback::TYPES[$type]." · LA minggu ke-{$la->week_number}", mb_substr($clean, 0, 200)));

        return $fb;
    }

    public function pendingFor(RoomActor $actor): int
    {
        $q = WeeklyReport::query()->where('ta_group_id', $actor->group->id);

        return match (true) {
            $actor->isStudent() => (clone $q)->whereIn('status', ['returned', 'cancelled'])->count(),
            $actor->isPrimary() => (clone $q)->where('status', 'pending')->count(),
            $actor->isCoordinator() => (clone $q)->where(fn ($w) => $w->where('status', 'pending_coordinator')
                ->orWhere(fn ($x) => $x->whereIn('status', ['pending', 'approved'])->whereDoesntHave('feedbacks')))->count(),
            default => 0,
        };
    }

    private function assertPrimaryPending(RoomActor $actor, WeeklyReport $la): void
    {
        abort_unless($la->ta_group_id === $actor->group->id, 404);
        if (! $actor->isPrimary()) {
            throw RuleViolationException::because([new Reason('not_primary_supervisor', 'Hanya Pembimbing Utama yang dapat menyetujui atau mengembalikan LA.')]);
        }
        if ($la->status !== 'pending') {
            throw RuleViolationException::because([new Reason('not_pending', 'LA ini tidak sedang menunggu persetujuan.')]);
        }
    }

    private function assertCoordinatorPending(RoomActor $actor, WeeklyReport $la): void
    {
        abort_unless($la->ta_group_id === $actor->group->id, 404);
        if (! $actor->isCoordinator()) {
            throw RuleViolationException::because([new Reason('not_coordinator', 'Hanya Koordinator TA prodi yang memvalidasi LA.')]);
        }
        if ($la->status !== 'pending_coordinator') {
            throw RuleViolationException::because([new Reason('not_pending_validation', 'LA ini tidak sedang menunggu validasi Koordinator.')]);
        }
    }

    private function note(RoomActor $actor, string $type, string $title, string $body): NotificationData
    {
        return new NotificationData(type: $type, title: $title, body: $body, routeName: 'm1.groups.weekly-reports',
            routeParams: ['group' => $actor->group->id], groupId: $actor->group->id);
    }
}
