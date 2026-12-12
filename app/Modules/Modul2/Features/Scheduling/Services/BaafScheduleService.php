<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Scheduling\Services;

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\MasterData\RoomData;
use App\Contracts\Modul1\MasterData\RoomReader;
use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul2\Features\Scheduling\Data\CoordinatorScheduleItem;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Ruang & Tautan Zoom oleh BAAF (M07 F07.2, Figma B05, B16–B18; ERD v2.0 assessment_schedules).
 *
 * Lanjutan alur CoordinatorScheduleService:
 *  - "Perlu ruang & tautan Zoom": jadwal drafted/venue_set dari Koordinator TA (seluruh prodi FITE).
 *  - Simpan & publikasikan: room_id + meeting_url wajib → status published, pengajuan → scheduled; undangan
 *    dikirim ke mahasiswa, pembimbing, dan penguji. Halaman Mahasiswa, Dosen, Koordinator, dan Dashboard BAAF
 *    membaca status published yang sama.
 *  - Perbarui ruang & tautan: alasan wajib, dicatat di schedule_changes; mahasiswa, dosen, dan Koordinator TA
 *    menerima notifikasi perubahan.
 */
final class BaafScheduleService
{
    /** Pengajuan yang tidak lagi relevan untuk penjadwalan. */
    private const CLOSED_STATUSES = ['completed', 'retake_required', 'rejected'];

    /** Skenario ?simulasi= yang dikenali (hanya local/testing). */
    public const SIM_SCENARIOS = ['antrean', 'dipublikasikan', 'detail', 'tinjau', 'perbarui'];

    /** Waktu Koordinator menetapkan jadwal TAIF-1 pada data simulasi, per tahap. */
    private const SAMPLE_TIME_SET = [
        'sempro' => '2027-01-08 11:18', 'ta1' => '2027-02-12 09:05', 'semhas' => '2027-04-23 10:12', 'ta2' => '2027-06-07 14:20',
    ];

    /** Tautan Zoom contoh TAIF-1 per tahap (Figma B16–B18). */
    public const SAMPLE_URLS = [
        'sempro' => 'https://zoom.us/j/8123456700',
        'ta1' => 'https://zoom.us/j/812345671',
        'semhas' => 'https://zoom.us/j/812345672',
        'ta2' => 'https://zoom.us/j/812345673',
    ];

    /** Isian modal contoh ?simulasi=perbarui: [ruang baru, tautan baru, alasan]. */
    public const SAMPLE_UPDATE = [
        'GD511',
        'https://zoom.us/j/8123456711',
        'Ruang GD421 dipakai untuk ujian susulan prodi pada jam yang sama, sehingga Seminar Proposal dipindahkan ke GD511 dengan tautan Zoom baru.',
    ];

    /** Master ruangan contoh untuk simulasi (id negatif, tidak menyentuh basis data). */
    private const SAMPLE_ROOMS = [
        ['GD421', 'Gedung 4 Lantai 2'],
        ['GD422', 'Gedung 4 Lantai 2'],
        ['GD511', 'Gedung 5 Lantai 1'],
        ['GD512', 'Gedung 5 Lantai 1'],
    ];

    public function __construct(
        private readonly CoordinatorScheduleService $schedules,
        private readonly RoomReader $rooms,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * Hanya akun BAAF aktif yang boleh membuka halaman Ruang & Tautan Zoom (cakupan seluruh prodi FITE).
     *
     * @throws NotAuthorizedException
     */
    public function authorizeBaaf(User $user): void
    {
        $type = $user->account_type;
        if (is_string($type)) {
            $type = AccountType::tryFrom($type);
        }

        if ($type !== AccountType::Baaf || ! $user->is_active) {
            throw NotAuthorizedException::for('membuka halaman Ruang & Tautan Zoom BAAF');
        }
    }

    /**
     * "Perlu ruang & tautan Zoom": jadwal yang hari & jamnya sudah ditetapkan Koordinator, belum dipublikasikan.
     *
     * @return list<CoordinatorScheduleItem>
     */
    public function queue(User $user, ?string $tab = null): array
    {
        $this->authorizeBaaf($user);

        $items = $this->schedules->itemsAcrossPrograms(fn (Builder $q): Builder => $q
            ->whereIn('sch.status', ['drafted', 'venue_set'])
            ->whereNotIn('sub.status', self::CLOSED_STATUSES)
            ->orderBy('sch.time_set_at')
            ->orderBy('g.official_code'));

        return $this->filterTab($items, $tab);
    }

    /**
     * "Sudah dipublikasikan": jadwal terbit, terbaru (tanggal & jam pelaksanaan) di atas.
     *
     * @return list<CoordinatorScheduleItem>
     */
    public function published(User $user, ?string $tab = null): array
    {
        $this->authorizeBaaf($user);

        return $this->filterTab($this->schedules->itemsAcrossPrograms(fn (Builder $q): Builder => $q
            ->where('sch.status', 'published')
            ->whereNotIn('sub.status', self::CLOSED_STATUSES)
            ->orderByDesc('sch.exam_date')
            ->orderByDesc('sch.start_time')
            ->orderBy('g.official_code')), $tab);
    }

    /** Lencana menu "Ruang & Tautan Zoom": total antrean semua tahap; 0 untuk selain BAAF. */
    public function pendingCount(User $user): int
    {
        try {
            return count($this->queue($user));
        } catch (NotAuthorizedException) {
            return 0;
        }
    }

    /**
     * Rincian satu pengajuan yang sudah dijadwalkan Koordinator (antrean maupun terbit).
     *
     * @throws NotAuthorizedException
     * @throws ResourceNotFoundException
     */
    public function find(User $user, int $submissionId): CoordinatorScheduleItem
    {
        $this->authorizeBaaf($user);

        $item = $this->schedules->itemsAcrossPrograms(fn (Builder $q): Builder => $q
            ->where('sub.id', $submissionId)
            ->whereNotNull('sch.id')
            ->whereNotIn('sub.status', self::CLOSED_STATUSES))[0] ?? null;

        if ($item === null) {
            throw ResourceNotFoundException::for('Jadwal', $submissionId);
        }

        return $item;
    }

    /**
     * Pilihan ruang: master Ruangan aktif Modul 1 (urut nama).
     *
     * @return list<RoomData>
     */
    public function activeRooms(): array
    {
        try {
            return array_values(array_filter($this->rooms->all(true), static fn (RoomData $r): bool => $r->isActive));
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Penetapan awal ruang & tautan Zoom lalu publikasi undangan.
     *
     * @throws NotAuthorizedException
     * @throws ResourceNotFoundException
     * @throws RuleViolationException
     * @throws ValidationException
     */
    public function publish(User $user, int $submissionId, mixed $roomId, string $meetingUrl): CoordinatorScheduleItem
    {
        $item = $this->find($user, $submissionId);
        if ($item->isPublished() || $item->scheduleId === null) {
            throw RuleViolationException::because(
                [new Reason('schedule_already_published', 'Jadwal ini sudah dipublikasikan. Gunakan Perbarui ruang & tautan untuk mengubahnya.')],
                'Jadwal ini sudah dipublikasikan. Gunakan Perbarui ruang & tautan untuk mengubahnya.',
            );
        }

        [$room, $url] = $this->validateVenue($roomId, $meetingUrl);
        $now = CarbonImmutable::now();
        $scheduleId = $item->scheduleId;

        DB::transaction(function () use ($scheduleId, $submissionId, $room, $url, $user, $now): void {
            $history = $this->history($scheduleId);
            $history[] = [
                'action' => 'published', 'by' => (int) $user->id, 'at' => $now->toIso8601String(),
                'room_id' => $room->id, 'room' => $room->name, 'meeting_url' => $url,
            ];

            DB::table('assessment_schedules')->where('id', $scheduleId)->update([
                'room_id' => $room->id,
                'meeting_url' => $url,
                'venue_set_by' => $user->id,
                'venue_set_at' => $now,
                'status' => 'published',
                'published_by' => $user->id,
                'published_at' => $now,
                'decision_history' => json_encode($history),
                'updated_at' => $now,
            ]);

            // Pengajuan ikut berstatus "scheduled" agar halaman Pengajuan/Penilaian menampilkan "Terjadwal".
            DB::table('assessment_submissions')->where('id', $submissionId)
                ->whereNotIn('status', [...self::CLOSED_STATUSES, 'scheduled'])
                ->update(['status' => 'scheduled', 'updated_at' => $now]);
        });

        $updated = $this->find($user, $submissionId);
        $this->notifyGroup($updated, new NotificationData(
            type: 'm2.schedule.published',
            title: "Undangan {$updated->stageName} · {$updated->groupCode}",
            body: "Jadwal {$updated->publishedLabel()}. Tautan Zoom: {$url}",
            routeName: 'm2.schedules.index',
            groupId: $updated->groupId,
            dedupeKey: "m2-sch-pub-{$scheduleId}",
        ));

        return $updated;
    }

    /**
     * Perbarui ruang & tautan Zoom jadwal yang sudah terbit, dengan alasan wajib.
     *
     * @throws NotAuthorizedException
     * @throws ResourceNotFoundException
     * @throws RuleViolationException
     * @throws ValidationException
     */
    public function updateVenue(User $user, int $submissionId, mixed $roomId, string $meetingUrl, string $reason): CoordinatorScheduleItem
    {
        $item = $this->find($user, $submissionId);
        if (! $item->isPublished() || $item->scheduleId === null) {
            throw RuleViolationException::because(
                [new Reason('schedule_not_published', 'Jadwal ini belum dipublikasikan. Gunakan Simpan & publikasikan jadwal.')],
                'Jadwal ini belum dipublikasikan. Gunakan Simpan & publikasikan jadwal.',
            );
        }

        [$room, $url] = $this->validateVenue($roomId, $meetingUrl);
        $this->assertChanged($item, $room->id, $url);
        $reason = self::validateReason($reason);

        $previous = ['room_id' => $item->roomId, 'room' => $item->room, 'meeting_url' => $item->meetingUrl];
        $next = ['room_id' => $room->id, 'room' => $room->name, 'meeting_url' => $url];
        $now = CarbonImmutable::now();
        $scheduleId = $item->scheduleId;

        DB::transaction(function () use ($scheduleId, $previous, $next, $reason, $user, $now): void {
            $history = $this->history($scheduleId);
            $history[] = ['action' => 'venue_changed', 'by' => (int) $user->id, 'at' => $now->toIso8601String(), 'reason' => $reason, ...$next];

            DB::table('schedule_changes')->insert([
                'assessment_schedule_id' => $scheduleId,
                'previous_value' => json_encode($previous),
                'new_value' => json_encode($next),
                'reason' => $reason,
                'changed_by' => $user->id,
                'changed_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('assessment_schedules')->where('id', $scheduleId)->update([
                'room_id' => $next['room_id'],
                'meeting_url' => $next['meeting_url'],
                'venue_set_by' => $user->id,
                'venue_set_at' => $now,
                'decision_history' => json_encode($history),
                'updated_at' => $now,
            ]);
        });

        $updated = $this->find($user, $submissionId);
        $roomLabel = ($previous['room'] ?? '—') !== $next['room'] ? "{$previous['room']} → {$next['room']}" : $next['room'];
        $data = new NotificationData(
            type: 'm2.schedule.venue_changed',
            title: "Ruang & tautan {$updated->stageName} diperbarui · {$updated->groupCode}",
            body: "Ruang: {$roomLabel}. Tautan Zoom: {$url}. Alasan: {$reason}",
            routeName: 'm2.schedules.index',
            groupId: $updated->groupId,
            dedupeKey: "m2-sch-venue-{$scheduleId}-{$now->getTimestamp()}",
        );

        $this->notifyGroup($updated, $data);
        $this->notifyCoordinators($updated->groupId, $data);

        return $updated;
    }

    /**
     * Validasi ruang (wajib, dari master Ruangan aktif) dan tautan Zoom (wajib, diawali https://).
     *
     * @return array{RoomData, string}
     *
     * @throws ValidationException
     */
    public function validateVenue(mixed $roomId, string $meetingUrl): array
    {
        $errors = [];

        $room = null;
        $id = is_int($roomId) || (is_string($roomId) && preg_match('/^\d+$/', trim($roomId))) ? (int) $roomId : null;
        if ($roomId === null || $roomId === '' || $roomId === 0 || $roomId === '0') {
            $errors['ruangId'] = 'Ruang wajib dipilih dari master Ruangan.';
        } elseif ($id === null || ($room = $this->activeRoom($id)) === null) {
            $errors['ruangId'] = 'Ruang tidak ditemukan atau sudah tidak aktif di master Ruangan.';
        }

        $url = trim($meetingUrl);
        if (($urlError = self::urlError($url)) !== null) {
            $errors['tautanZoom'] = $urlError;
        }

        if ($errors !== [] || $room === null) {
            throw ValidationException::withMessages($errors);
        }

        return [$room, $url];
    }

    /** Pesan galat tautan Zoom; null bila sah. */
    public static function urlError(string $url): ?string
    {
        $url = trim($url);

        return match (true) {
            $url === '' => 'Tautan Zoom wajib diisi.',
            ! str_starts_with(strtolower($url), 'https://') => 'Tautan Zoom wajib diawali https://.',
            mb_strlen($url) > 500 => 'Tautan Zoom paling banyak 500 karakter.',
            filter_var($url, FILTER_VALIDATE_URL) === false || preg_match('/\s/', $url) === 1 => 'Tautan Zoom tidak valid. Contoh: https://zoom.us/j/8123456700.',
            default => null,
        };
    }

    /** @throws ValidationException */
    public static function validateReason(string $reason): string
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['alasan' => 'Alasan perubahan wajib diisi.']);
        }
        if (mb_strlen($reason) > 1000) {
            throw ValidationException::withMessages(['alasan' => 'Alasan perubahan paling banyak 1000 karakter.']);
        }

        return $reason;
    }

    /** @throws ValidationException */
    public function assertChanged(CoordinatorScheduleItem $item, int $roomId, string $url): void
    {
        if ($item->roomId === $roomId && $item->meetingUrl === $url) {
            throw ValidationException::withMessages([
                'ruangId' => 'Ruang dan tautan Zoom sama dengan yang sudah dipublikasikan. Ubah salah satunya terlebih dahulu.',
            ]);
        }
    }

    // ------------------------------------------------------------------ simulasi (local/testing)

    /**
     * Master ruangan contoh untuk simulasi.
     *
     * @return list<RoomData>
     */
    public static function sampleRooms(): array
    {
        return array_map(
            static fn (array $r): RoomData => new RoomData(self::sampleRoomId($r[0]), $r[0], $r[1], 30, true),
            self::SAMPLE_ROOMS,
        );
    }

    /** "GD421" → -421 */
    public static function sampleRoomId(string $name): int
    {
        return -(int) preg_replace('/\D/', '', $name);
    }

    /**
     * Data contoh ?simulasi= (tanpa menyentuh basis data); null bila skenario tidak dikenal.
     *  - antrean/detail          : TAIF-1 di Perlu ruang & tautan Zoom + 3 kelompok Terjadwal (Seminar Proposal).
     *  - dipublikasikan/tinjau/perbarui : antrean kosong, TAIF-1 Terjadwal di Sudah dipublikasikan.
     *
     * @return array{queue: list<CoordinatorScheduleItem>, published: list<CoordinatorScheduleItem>}|null
     */
    public function sample(string $scenario, string $tab): ?array
    {
        $scenario = strtolower(trim($scenario));
        if (! in_array($scenario, self::SIM_SCENARIOS, true)) {
            return null;
        }
        $tab = array_key_exists($tab, CoordinatorScheduleService::TABS) ? $tab : 'sempro';

        $base = $this->schedules->sample('diteruskan', $tab) ?? ['queue' => [], 'scheduled' => []];
        $timeSet = StudentScheduleService::at(self::SAMPLE_TIME_SET[$tab]);

        $taif1 = null;
        $others = [];
        foreach ($base['scheduled'] as $item) {
            if ($item->groupCode === 'TAIF-1') {
                $taif1 = $item;

                continue;
            }
            $number = (int) substr($item->groupCode, strrpos($item->groupCode, '-') + 1);
            $others[] = $item->withVenue(
                self::sampleRoomId((string) $item->room), $item->room, sprintf('https://zoom.us/j/81234567%02d', $number), 'published', $timeSet,
            );
        }

        if ($taif1 === null) {
            return null;
        }

        if (in_array($scenario, ['antrean', 'detail'], true)) {
            return ['queue' => [$taif1->withVenue(null, null, null, 'drafted', $timeSet)], 'published' => $others];
        }

        $published = $taif1->withVenue(self::sampleRoomId('GD421'), 'GD421', self::SAMPLE_URLS[$tab], 'published', $timeSet);

        return ['queue' => [], 'published' => [$published, ...$others]];
    }

    // ------------------------------------------------------------------ internal

    private function activeRoom(int $id): ?RoomData
    {
        foreach ($this->activeRooms() as $room) {
            if ($room->id === $id) {
                return $room;
            }
        }

        return null;
    }

    /** @return list<array<string, mixed>> */
    private function history(int $scheduleId): array
    {
        $history = json_decode((string) DB::table('assessment_schedules')->where('id', $scheduleId)->lockForUpdate()->value('decision_history'), true);

        return is_array($history) ? array_values($history) : [];
    }

    /**
     * @param  list<CoordinatorScheduleItem>  $items
     * @return list<CoordinatorScheduleItem>
     */
    private function filterTab(array $items, ?string $tab): array
    {
        return $tab === null ? array_values($items) : array_values(array_filter($items, static fn (CoordinatorScheduleItem $i): bool => $i->tab === $tab));
    }

    /** Mahasiswa anggota, pembimbing, dan penguji kelompok. */
    private function notifyGroup(CoordinatorScheduleItem $item, NotificationData $data): void
    {
        try {
            $this->notifications->notifyGroup($item->groupId, [
                GroupRole::Member, GroupRole::PrimarySupervisor, GroupRole::SecondarySupervisor,
                GroupRole::Examiner1, GroupRole::Examiner2,
            ], $data);
        } catch (Throwable) {
            // Kegagalan notifikasi tidak membatalkan jadwal yang sudah tersimpan.
        }
    }

    /** Koordinator TA aktif dari prodi kelompok. */
    private function notifyCoordinators(int $groupId, NotificationData $data): void
    {
        try {
            $programId = DB::table('ta_groups')->where('id', $groupId)->value('study_program_id');
            $ids = DB::table('users')
                ->where('account_type', AccountType::Coordinator->value)
                ->where('study_program_id', $programId)
                ->where('is_active', true)
                ->pluck('id')->map(fn ($id): int => (int) $id)->all();
            if ($ids !== []) {
                $this->notifications->notifyMany($ids, $data);
            }
        } catch (Throwable) {
            // Kegagalan notifikasi tidak membatalkan perubahan yang sudah tersimpan.
        }
    }
}
