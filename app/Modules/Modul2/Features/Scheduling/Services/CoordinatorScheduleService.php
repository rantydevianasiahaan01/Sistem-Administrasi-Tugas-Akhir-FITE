<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Scheduling\Services;

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Groups\GroupRole;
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
 * Penjadwalan seminar/sidang oleh Koordinator TA (M07, Figma K13, K29–K31; ERD v2.0 assessment_schedules).
 *
 * Alur status yang dibaca halaman Mahasiswa, Dosen, dan Dashboard BAAF:
 *  1. assessment_submissions.status = ready_to_schedule tanpa jadwal → "Menunggu Jadwal Koordinator".
 *  2. Koordinator menetapkan tanggal & jam → assessment_schedules (drafted) → "Menunggu Ruang & Zoom BAAF".
 *  3. BAAF menetapkan ruang/Zoom lalu mempublikasikan → published → "Terjadwal".
 *
 * Perubahan jadwal wajib beralasan dan dicatat di schedule_changes. Koordinator hanya melihat dan
 * mengubah kelompok di prodi yang dikoordinasinya.
 */
final class CoordinatorScheduleService
{
    /** Tab kegiatan asesmen, berurutan. */
    public const TABS = [
        'sempro' => 'Seminar Proposal',
        'ta1' => 'Sidang TA-I',
        'semhas' => 'Seminar Hasil',
        'ta2' => 'Sidang TA-II',
    ];

    /** Pengajuan yang tidak lagi relevan untuk penjadwalan. */
    private const CLOSED_STATUSES = ['completed', 'retake_required', 'rejected'];

    /** Skenario ?simulasi= yang dikenali (hanya local/testing). */
    public const SIM_SCENARIOS = ['antrean', 'diteruskan', 'detail', 'ubah'];

    public function __construct(private readonly NotificationService $notifications) {}

    /**
     * Hanya akun Koordinator TA aktif dengan prodi yang boleh membuka halaman Penjadwalan.
     *
     * @return int id prodi yang dikoordinasi
     *
     * @throws NotAuthorizedException
     */
    public function authorizeCoordinator(User $user): int
    {
        $type = $user->account_type;
        if (is_string($type)) {
            $type = AccountType::tryFrom($type);
        }

        if ($type !== AccountType::Coordinator || $user->study_program_id === null || ! $user->is_active) {
            throw NotAuthorizedException::for('membuka halaman penjadwalan Koordinator TA');
        }

        return (int) $user->study_program_id;
    }

    /**
     * "Perlu dijadwalkan": pengajuan berstatus ready_to_schedule yang belum memiliki jadwal.
     *
     * @return list<CoordinatorScheduleItem>
     */
    public function queue(User $user, ?string $tab = null): array
    {
        $programId = $this->authorizeCoordinator($user);

        $items = $this->hydrate($this->safeGet(fn () => $this->baseQuery($programId)
            ->where('sub.status', 'ready_to_schedule')
            ->whereNull('sch.id')
            ->orderBy('sub.updated_at')
            ->orderBy('g.official_code')));

        usort($items, static fn (CoordinatorScheduleItem $a, CoordinatorScheduleItem $b): int => [$a->approvedAt?->getTimestamp() ?? 0, $a->groupCode] <=> [$b->approvedAt?->getTimestamp() ?? 0, $b->groupCode]);

        return $this->filterTab($items, $tab);
    }

    /**
     * "Sudah dijadwalkan": pengajuan yang sudah memiliki jadwal (menunggu BAAF atau terbit), terbaru di atas.
     *
     * @return list<CoordinatorScheduleItem>
     */
    public function scheduled(User $user, ?string $tab = null): array
    {
        $programId = $this->authorizeCoordinator($user);

        return $this->filterTab($this->hydrate($this->safeGet(fn () => $this->baseQuery($programId)
            ->whereNotNull('sch.id')
            ->whereNotIn('sub.status', self::CLOSED_STATUSES)
            ->orderByDesc('sch.exam_date')
            ->orderByDesc('sch.start_time')
            ->orderBy('g.official_code'))), $tab);
    }

    /**
     * Jumlah antrean "Perlu dijadwalkan" per tab.
     *
     * @param  list<CoordinatorScheduleItem>  $queue
     * @return array<string, int>
     */
    public static function countsByTab(array $queue): array
    {
        $counts = array_fill_keys(array_keys(self::TABS), 0);
        foreach ($queue as $item) {
            $counts[$item->tab]++;
        }

        return $counts;
    }

    /** Lencana menu "Penjadwalan": total antrean semua tahap; 0 untuk selain Koordinator TA. */
    public function pendingCount(User $user): int
    {
        try {
            return count($this->queue($user));
        } catch (NotAuthorizedException) {
            return 0;
        }
    }

    /**
     * Rincian satu pengajuan (antrean maupun sudah dijadwalkan) milik prodi Koordinator.
     *
     * @throws NotAuthorizedException
     * @throws ResourceNotFoundException
     */
    public function find(User $user, int $submissionId): CoordinatorScheduleItem
    {
        $programId = $this->authorizeCoordinator($user);

        $row = $this->safeGet(fn () => $this->baseQuery(null)->where('sub.id', $submissionId))[0] ?? null;
        if ($row === null || in_array($row->submission_status, self::CLOSED_STATUSES, true)
            || ($row->schedule_id === null && $row->submission_status !== 'ready_to_schedule')) {
            throw ResourceNotFoundException::for('Pengajuan', $submissionId);
        }

        if ((int) $row->study_program_id !== $programId) {
            throw NotAuthorizedException::for('menjadwalkan kelompok di luar prodi yang Anda koordinasi');
        }

        return $this->hydrate([$row])[0];
    }

    /**
     * Penetapan awal tanggal & jam, lalu diteruskan ke BAAF untuk ruang dan tautan Zoom.
     *
     * @throws NotAuthorizedException
     * @throws ResourceNotFoundException
     * @throws RuleViolationException
     * @throws ValidationException
     */
    public function assign(User $user, int $submissionId, string $date, string $start, string $end): CoordinatorScheduleItem
    {
        $item = $this->find($user, $submissionId);
        if ($item->isScheduled()) {
            throw RuleViolationException::because(
                [new Reason('schedule_already_set', 'Kelompok ini sudah dijadwalkan. Gunakan Simpan perubahan jadwal untuk mengubahnya.')],
                'Kelompok ini sudah dijadwalkan. Gunakan Simpan perubahan jadwal untuk mengubahnya.',
            );
        }

        [$date, $start, $end] = self::validateSlot($date, $start, $end);
        $now = CarbonImmutable::now();

        DB::table('assessment_schedules')->insert([
            'assessment_submission_id' => $submissionId,
            'exam_date' => $date,
            'start_time' => $start,
            'end_time' => $end,
            'time_set_by' => $user->id,
            'time_set_at' => $now,
            'status' => 'drafted',
            'decision_history' => json_encode([[
                'action' => 'time_set',
                'by' => (int) $user->id,
                'at' => $now->toIso8601String(),
                'exam_date' => $date,
                'start_time' => $start,
                'end_time' => $end,
            ]]),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $updated = $this->find($user, $submissionId);
        $label = self::slotLabel($date, $start, $end);

        $this->notifyBaaf(new NotificationData(
            type: 'm2.schedule.time_set',
            title: "Tetapkan ruang & Zoom {$updated->stageName} · {$updated->groupCode}",
            body: "Koordinator TA menetapkan jadwal {$label}. Tetapkan ruang dan tautan Zoom lalu publikasikan.",
            routeName: 'm2.schedules.index',
            groupId: $updated->groupId,
            dedupeKey: "m2-sch-set-{$submissionId}",
        ));

        return $updated;
    }

    /**
     * Ubah jadwal / jadwal ulang dengan alasan wajib. BAAF selalu diberi notifikasi; mahasiswa dan dosen kelompok
     * hanya bila jadwal sudah dipublikasikan BAAF, karena draf belum boleh mereka ketahui (AC-F07.3-01, DEF-BB-005).
     *
     * @throws NotAuthorizedException
     * @throws ResourceNotFoundException
     * @throws RuleViolationException
     * @throws ValidationException
     */
    public function reschedule(User $user, int $submissionId, string $date, string $start, string $end, string $reason): CoordinatorScheduleItem
    {
        $item = $this->find($user, $submissionId);
        if (! $item->isScheduled() || $item->scheduleId === null) {
            throw RuleViolationException::because(
                [new Reason('schedule_not_set', 'Kelompok ini belum dijadwalkan.')],
                'Kelompok ini belum dijadwalkan.',
            );
        }

        [$date, $start, $end] = self::validateSlot($date, $start, $end);

        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['alasan' => 'Alasan perubahan jadwal wajib diisi.']);
        }
        if (mb_strlen($reason) > 1000) {
            throw ValidationException::withMessages(['alasan' => 'Alasan perubahan jadwal paling banyak 1000 karakter.']);
        }

        $previous = [
            'exam_date' => $item->examDate?->toDateString(),
            'start_time' => $item->startTime,
            'end_time' => $item->endTime,
        ];
        $next = ['exam_date' => $date, 'start_time' => $start, 'end_time' => $end];

        if ($previous === $next) {
            throw ValidationException::withMessages(['tanggal' => 'Jadwal baru sama dengan jadwal semula. Ubah tanggal atau jam terlebih dahulu.']);
        }

        $now = CarbonImmutable::now();
        $scheduleId = $item->scheduleId;

        DB::transaction(function () use ($scheduleId, $previous, $next, $reason, $user, $now): void {
            $history = json_decode((string) DB::table('assessment_schedules')->where('id', $scheduleId)->lockForUpdate()->value('decision_history'), true);
            $history = is_array($history) ? $history : [];
            $history[] = ['action' => 'rescheduled', 'by' => (int) $user->id, 'at' => $now->toIso8601String(), 'reason' => $reason, ...$next];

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
                ...$next,
                'time_set_by' => $user->id,
                'time_set_at' => $now,
                'decision_history' => json_encode($history),
                'updated_at' => $now,
            ]);
        });

        $updated = $this->find($user, $submissionId);
        $label = self::slotLabel($date, $start, $end);
        $data = new NotificationData(
            type: 'm2.schedule.changed',
            title: "Jadwal {$updated->stageName} diubah · {$updated->groupCode}",
            body: "Jadwal baru: {$label}. Alasan: {$reason}",
            routeName: 'm2.schedules.index',
            groupId: $updated->groupId,
            dedupeKey: "m2-sch-chg-{$scheduleId}-{$now->getTimestamp()}",
        );

        $published = DB::table('assessment_schedules')->where('id', $scheduleId)->value('status') === 'published';
        if ($published) {
            try {
                $this->notifications->notifyGroup($updated->groupId, [
                    GroupRole::Member, GroupRole::PrimarySupervisor, GroupRole::SecondarySupervisor,
                    GroupRole::Examiner1, GroupRole::Examiner2,
                ], $data);
            } catch (Throwable) {
                // Kegagalan notifikasi tidak membatalkan perubahan yang sudah tersimpan.
            }
        }
        $this->notifyBaaf($data);

        return $updated;
    }

    /**
     * Validasi slot: tanggal YYYY-MM-DD wajib, jam 24 jam (HH:MM atau HH.MM), jam selesai setelah jam mulai.
     *
     * @return array{string, string, string} [tanggal, mulai "HH:MM", selesai "HH:MM"]
     *
     * @throws ValidationException
     */
    public static function validateSlot(string $date, string $start, string $end): array
    {
        $errors = [];
        $date = trim($date);

        if ($date === '') {
            $errors['tanggal'] = 'Tanggal pelaksanaan wajib diisi.';
        } elseif (self::parseDate($date) === null) {
            $errors['tanggal'] = 'Format tanggal pelaksanaan harus YYYY-MM-DD.';
        }

        $from = self::normalizeTime($start);
        $to = self::normalizeTime($end);
        if ($from === null) {
            $errors['jamMulai'] = 'Jam mulai wajib diisi dalam format 24 jam (00.00–23.59).';
        }
        if ($to === null) {
            $errors['jamSelesai'] = 'Jam selesai wajib diisi dalam format 24 jam (00.00–23.59).';
        }
        if ($from !== null && $to !== null && $to <= $from) {
            $errors['jamSelesai'] = 'Jam selesai harus setelah jam mulai.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        /** @var string $from */
        /** @var string $to */
        return [$date, $from, $to];
    }

    /** "08.00", "8:00", "08:00:00" → "08:00"; null bila bukan jam 24 jam yang sah. */
    public static function normalizeTime(?string $value): ?string
    {
        if ($value === null || ! preg_match('/^\s*([01]?\d|2[0-3])[:.]([0-5]\d)(?::[0-5]\d)?\s*$/', $value, $m)) {
            return null;
        }

        return str_pad($m[1], 2, '0', STR_PAD_LEFT).':'.$m[2];
    }

    public static function parseDate(?string $value): ?CarbonImmutable
    {
        if ($value === null || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', trim($value), $m) || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return null;
        }

        return CarbonImmutable::create((int) $m[1], (int) $m[2], (int) $m[3], 0, 0, 0, StudentScheduleService::ZONE);
    }

    /** "Senin, 11 Januari 2027" */
    public static function longDate(?string $date): ?string
    {
        return self::parseDate($date)?->locale('id')->translatedFormat('l, j F Y');
    }

    /** "2 jam", "1 jam 30 menit", "45 menit"; null bila jam tidak sah atau selesai ≤ mulai. */
    public static function durationLabel(?string $start, ?string $end): ?string
    {
        $from = self::normalizeTime($start);
        $to = self::normalizeTime($end);
        if ($from === null || $to === null || $to <= $from) {
            return null;
        }

        $minutes = ((int) substr($to, 0, 2) * 60 + (int) substr($to, 3)) - ((int) substr($from, 0, 2) * 60 + (int) substr($from, 3));
        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return trim(($hours > 0 ? "{$hours} jam" : '').($rest > 0 ? " {$rest} menit" : ''));
    }

    /** "Senin, 11 Januari 2027 · 10.00–12.00 WIB" */
    public static function slotLabel(string $date, string $start, string $end): string
    {
        return (self::longDate($date) ?? $date).' · '.StudentScheduleService::timeLabel($start, $end);
    }

    /** Kunci tab dari nama tahap ("Sidang TA-II" → ta2), dengan urutan tahap sebagai cadangan. */
    public static function tabFor(?string $stageName, ?int $order = null): string
    {
        $name = strtolower(trim((string) $stageName));

        return match (true) {
            str_contains($name, 'proposal') => 'sempro',
            str_contains($name, 'hasil') => 'semhas',
            str_contains($name, 'ta-ii'), str_contains($name, 'ta ii'), str_contains($name, 'ta-2'), str_contains($name, 'ta 2') => 'ta2',
            str_contains($name, 'ta-i'), str_contains($name, 'ta i'), str_contains($name, 'ta-1'), str_contains($name, 'ta 1') => 'ta1',
            default => match ($order) {
                2 => 'ta1',
                3 => 'semhas',
                4 => 'ta2',
                default => 'sempro',
            },
        };
    }

    // ------------------------------------------------------------------ simulasi (local/testing)

    /** Tanggal & jam bawaan formulir simulasi per tahap (Figma K29–K31). */
    public const SAMPLE_FORM = [
        'sempro' => ['2027-01-11', '10:00', '12:00'],
        'ta1' => ['2027-02-15', '08:30', '10:30'],
        'semhas' => ['2027-04-26', '13:30', '15:30'],
        'ta2' => ['2027-06-14', '09:00', '12:00'],
    ];

    /** Formulir & alasan contoh untuk ?simulasi=ubah (TAIF-1 Seminar Proposal). */
    public const SAMPLE_RESCHEDULE = ['2027-01-12', '09:00', '11:00', 'Penguji 1 berhalangan pada jam semula; jadwal dimajukan menjadi 09.00–11.00 WIB.'];

    private const SAMPLE_APPROVED = [
        'sempro' => '2027-01-06 10:40', 'ta1' => '2027-02-11 10:40', 'semhas' => '2027-04-22 15:36', 'ta2' => '2027-06-03 15:36',
    ];

    /** Jadwal TAIF-1 setelah diteruskan ke BAAF, per tahap (13.00–15.00 WIB). */
    private const SAMPLE_FORWARDED = [
        'sempro' => '2027-01-12', 'ta1' => '2027-02-16', 'semhas' => '2027-04-27', 'ta2' => '2027-06-15',
    ];

    /** @var array<string, array{title: string, field: string, members: list<array{string, string, string}>, lecturers: array{string, string, string, string}, date?: string, time?: array{string, string}, room?: string}> */
    private const SAMPLE_GROUPS = [
        'TAIF-1' => [
            'title' => 'Sistem Rekomendasi Topik Tugas Akhir Berbasis Kemiripan Semantik pada Repositori FITE',
            'field' => 'Information Retrieval',
            'members' => [['Nadia Siregar', '11322001', '13IF1'], ['Yosua Hutapea', '11322015', '13IF1'], ['Grace Simanjuntak', '11322027', '13IF2']],
            'lecturers' => ['Dr. Rosni Panjaitan, M.T.', 'Dr. Tiur Gultom, M.Sc.', 'Samuel Pardede, S.T., M.Kom.', 'Jaya Santoso, S.Si., M.Si.'],
        ],
        'TAIF-7' => [
            'title' => 'Klasifikasi Berita Hoaks Berbahasa Batak Toba',
            'field' => 'Natural Language Processing',
            'members' => [['Tiur Simbolon', '11322009', '13IF1'], ['Kevin Situmorang', '11322017', '13IF2'], ['Clara Simanjuntak', '11322031', '13IF2']],
            'lecturers' => ['Dr. Rosni Panjaitan, M.T.', 'Andreas Hutabarat, S.T., M.Eng.', 'Samuel Pardede, S.T., M.Kom.', 'Maria Tambunan, S.Kom., M.Kom.'],
            'date' => '2027-01-12', 'time' => ['08:00', '10:00'], 'room' => 'GD421',
        ],
        'TAIF-8' => [
            'title' => 'Prediksi Hasil Panen Padi Berbasis Data Cuaca',
            'field' => 'Data Science',
            'members' => [['Ester Pasaribu', '11322011', '13IF1'], ['Hans Sihombing', '11322019', '13IF2'], ['Lia Nainggolan', '11322033', '13IF2']],
            'lecturers' => ['Andreas Hutabarat, S.T., M.Eng.', 'Dr. Tiur Gultom, M.Sc.', 'Jaya Santoso, S.Si., M.Si.', 'Samuel Pardede, S.T., M.Kom.'],
            'date' => '2027-01-11', 'time' => ['10:00', '12:00'], 'room' => 'GD422',
        ],
        'TAIF-11' => [
            'title' => 'Optimasi Rute Angkutan Kota Balige',
            'field' => 'Riset Operasi',
            'members' => [['Daniel Napitupulu', '11322006', '13IF1'], ['Sarah Manurung', '11322007', '13IF1'], ['Rafael Sinaga', '11322008', '13IF2']],
            'lecturers' => ['Andreas Hutabarat, S.T., M.Eng.', 'Maria Tambunan, S.Kom., M.Kom.', 'Dr. Rosni Panjaitan, M.T.', 'Jaya Santoso, S.Si., M.Si.'],
            'date' => '2027-01-11', 'time' => ['08:00', '10:00'], 'room' => 'GD421',
        ],
    ];

    /**
     * Data contoh ?simulasi= (tanpa menyentuh basis data); null bila skenario tidak dikenal.
     *  - antrean/detail : TAIF-1 di Perlu dijadwalkan + 3 kelompok Terjadwal (Seminar Proposal).
     *  - diteruskan     : antrean kosong, TAIF-1 "Menunggu Ruang & Zoom BAAF".
     *  - ubah           : TAIF-1 sudah Terjadwal dan dibuka dalam mode ubah jadwal.
     *
     * @return array{queue: list<CoordinatorScheduleItem>, scheduled: list<CoordinatorScheduleItem>}|null
     */
    public function sample(string $scenario, string $tab): ?array
    {
        $scenario = strtolower(trim($scenario));
        if (! in_array($scenario, self::SIM_SCENARIOS, true)) {
            return null;
        }
        $tab = array_key_exists($tab, self::TABS) ? $tab : 'sempro';

        $others = $tab === 'sempro'
            ? [$this->sampleItem('TAIF-7', 'sempro', 'published'), $this->sampleItem('TAIF-8', 'sempro', 'published'), $this->sampleItem('TAIF-11', 'sempro', 'published')]
            : [];

        return match ($scenario) {
            'antrean', 'detail' => ['queue' => [$this->sampleItem('TAIF-1', $tab, null)], 'scheduled' => $others],
            'diteruskan' => ['queue' => [], 'scheduled' => [$this->sampleItem('TAIF-1', $tab, 'drafted'), ...$others]],
            default => ['queue' => [], 'scheduled' => [$this->sampleItem('TAIF-1', $tab, 'published'), ...$others]],
        };
    }

    private function sampleItem(string $code, string $tab, ?string $status): CoordinatorScheduleItem
    {
        $g = self::SAMPLE_GROUPS[$code];
        $number = (int) substr($code, strrpos($code, '-') + 1);
        $date = $g['date'] ?? self::SAMPLE_FORWARDED[$tab];
        [$start, $end] = $g['time'] ?? ['13:00', '15:00'];

        return new CoordinatorScheduleItem(
            submissionId: -$number,
            groupId: $number,
            groupCode: $code,
            programCode: 'S1IF',
            title: $g['title'],
            field: $g['field'],
            members: array_map(static fn (array $m): array => ['name' => $m[0], 'nim' => $m[1], 'class' => $m[2], 'initials' => self::initials($m[0])], $g['members']),
            supervisor1: $g['lecturers'][0],
            supervisor2: $g['lecturers'][1],
            examiner1: $g['lecturers'][2],
            examiner2: $g['lecturers'][3],
            stageName: self::TABS[$tab],
            tab: $tab,
            approvedAt: StudentScheduleService::at(self::SAMPLE_APPROVED[$tab]),
            scheduleId: $status !== null ? $number : null,
            examDate: $status !== null ? StudentScheduleService::at($date) : null,
            startTime: $status !== null ? $start : null,
            endTime: $status !== null ? $end : null,
            room: $status === 'published' ? ($g['room'] ?? 'GD421') : null,
            meetingUrl: null,
            scheduleStatus: $status,
        );
    }

    /**
     * Kueri jadwal lintas prodi untuk halaman Ruang & Tautan Zoom BAAF (BaafScheduleService). Otorisasi menjadi
     * tanggung jawab pemanggil; $constrain menambahkan filter/urutan pada kueri dasar (alias sub, g, st, sch, r).
     *
     * @internal
     *
     * @param  callable(Builder): Builder  $constrain
     * @return list<CoordinatorScheduleItem>
     */
    public function itemsAcrossPrograms(callable $constrain): array
    {
        return $this->hydrate($this->safeGet(fn () => $constrain($this->baseQuery(null))));
    }

    // ------------------------------------------------------------------ internal

    private function baseQuery(?int $programId): Builder
    {
        $approvedAt = DB::table('submission_approvals as sa')
            ->selectRaw('max(sa.decided_at)')
            ->whereColumn('sa.assessment_submission_id', 'sub.id')
            ->where('sa.step', 'coordinator')
            ->where('sa.decision', 'approved');

        $field = DB::table('title_proposals as tp')
            ->select('tp.field')
            ->whereColumn('tp.ta_group_id', 'g.id')
            ->orderByRaw("(tp.status = 'approved') desc")
            ->orderByDesc('tp.id')
            ->limit(1);

        return DB::table('assessment_submissions as sub')
            ->join('ta_groups as g', 'g.id', '=', 'sub.ta_group_id')
            ->join('study_programs as sp', 'sp.id', '=', 'g.study_program_id')
            ->leftJoin('stages as st', 'st.id', '=', 'sub.stage_id')
            ->leftJoin('assessment_schedules as sch', 'sch.assessment_submission_id', '=', 'sub.id')
            ->leftJoin('rooms as r', 'r.id', '=', 'sch.room_id')
            ->when($programId !== null, fn (Builder $q) => $q->where('g.study_program_id', $programId))
            ->select([
                'sub.id as submission_id', 'sub.ta_group_id', 'sub.status as submission_status', 'sub.updated_at as submission_updated_at',
                'g.official_code', 'g.current_title', 'g.study_program_id', 'sp.code as program_code',
                'st.name as stage_name', 'st.order as stage_order',
                'sch.id as schedule_id', 'sch.exam_date', 'sch.start_time', 'sch.end_time', 'sch.meeting_url', 'sch.status as schedule_status',
                'sch.time_set_at', 'sch.room_id', 'r.name as room_name',
            ])
            ->selectSub($approvedAt, 'approved_at')
            ->selectSub($field, 'field');
    }

    /**
     * @param  callable(): Builder  $query
     * @return list<object>
     */
    private function safeGet(callable $query): array
    {
        try {
            return $query()->get()->all();
        } catch (Throwable) {
            return []; // tabel M06/M07 belum tersedia (mis. kontrak fake) → daftar kosong
        }
    }

    /**
     * @param  list<object>  $rows
     * @return list<CoordinatorScheduleItem>
     */
    private function hydrate(array $rows): array
    {
        if ($rows === []) {
            return [];
        }

        $groupIds = array_values(array_unique(array_map(static fn (object $r): int => (int) $r->ta_group_id, $rows)));
        $members = $this->membersByGroup($groupIds);
        $lecturers = $this->lecturersByGroup($groupIds);

        return array_map(function (object $row) use ($members, $lecturers): CoordinatorScheduleItem {
            $groupId = (int) $row->ta_group_id;
            $names = $lecturers[$groupId] ?? [];
            $approved = $row->approved_at ?? $row->submission_updated_at;

            return new CoordinatorScheduleItem(
                submissionId: (int) $row->submission_id,
                groupId: $groupId,
                groupCode: (string) $row->official_code,
                programCode: (string) $row->program_code,
                title: $row->current_title !== null && $row->current_title !== '' ? (string) $row->current_title : 'Judul belum ditetapkan',
                field: $row->field !== null && $row->field !== '' ? (string) $row->field : null,
                members: $members[$groupId] ?? [],
                supervisor1: $names['supervisor_1'] ?? null,
                supervisor2: $names['supervisor_2'] ?? null,
                examiner1: $names['examiner_1'] ?? null,
                examiner2: $names['examiner_2'] ?? null,
                stageName: (string) ($row->stage_name ?? 'Seminar/Sidang'),
                tab: self::tabFor($row->stage_name, $row->stage_order !== null ? (int) $row->stage_order : null),
                approvedAt: $approved !== null ? CarbonImmutable::parse((string) $approved) : null,
                scheduleId: $row->schedule_id !== null ? (int) $row->schedule_id : null,
                examDate: $row->exam_date !== null ? CarbonImmutable::parse((string) $row->exam_date, StudentScheduleService::ZONE)->startOfDay() : null,
                startTime: $row->start_time !== null ? substr((string) $row->start_time, 0, 5) : null,
                endTime: $row->end_time !== null ? substr((string) $row->end_time, 0, 5) : null,
                room: $row->room_name !== null ? (string) $row->room_name : null,
                meetingUrl: $row->meeting_url !== null && $row->meeting_url !== '' ? (string) $row->meeting_url : null,
                scheduleStatus: $row->schedule_status !== null ? (string) $row->schedule_status : null,
                timeSetAt: $row->time_set_at !== null ? CarbonImmutable::parse((string) $row->time_set_at) : null,
                roomId: $row->room_id !== null ? (int) $row->room_id : null,
            );
        }, $rows);
    }

    /**
     * @param  list<CoordinatorScheduleItem>  $items
     * @return list<CoordinatorScheduleItem>
     */
    private function filterTab(array $items, ?string $tab): array
    {
        return $tab === null ? array_values($items) : array_values(array_filter($items, static fn (CoordinatorScheduleItem $i): bool => $i->tab === $tab));
    }

    /**
     * @param  list<int>  $groupIds
     * @return array<int, list<array{name: string, nim: string, class: ?string, initials: string}>>
     */
    private function membersByGroup(array $groupIds): array
    {
        $out = [];
        foreach (DB::table('group_members as m')
            ->join('users as u', 'u.id', '=', 'm.student_id')
            ->whereIn('m.ta_group_id', $groupIds)
            ->where('m.is_active', true)
            ->orderBy('u.username')
            ->get(['m.ta_group_id', 'u.name', 'u.username', 'u.class']) as $m) {
            $out[(int) $m->ta_group_id][] = [
                'name' => (string) $m->name,
                'nim' => (string) $m->username,
                'class' => $m->class !== null && $m->class !== '' ? (string) $m->class : null,
                'initials' => self::initials((string) $m->name),
            ];
        }

        return $out;
    }

    /**
     * @param  list<int>  $groupIds
     * @return array<int, array<string, string>> peran → nama dosen aktif
     */
    private function lecturersByGroup(array $groupIds): array
    {
        $out = [];
        foreach (DB::table('group_lecturers as gl')
            ->join('users as u', 'u.id', '=', 'gl.lecturer_id')
            ->whereIn('gl.ta_group_id', $groupIds)
            ->where('gl.is_active', true)
            ->orderBy('gl.id')
            ->get(['gl.ta_group_id', 'gl.role', 'u.name']) as $l) {
            $out[(int) $l->ta_group_id][(string) $l->role] ??= (string) $l->name;
        }

        return $out;
    }

    private function notifyBaaf(NotificationData $data): void
    {
        try {
            $ids = DB::table('users')->where('account_type', AccountType::Baaf->value)->where('is_active', true)
                ->pluck('id')->map(fn ($id): int => (int) $id)->all();
            if ($ids !== []) {
                $this->notifications->notifyMany($ids, $data);
            }
        } catch (Throwable) {
            // Kegagalan notifikasi tidak membatalkan jadwal yang sudah tersimpan.
        }
    }

    /** "Nadia Siregar" → "NS" */
    public static function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim(explode(',', $name)[0])) ?: [];
        $letters = '';
        foreach (array_slice(array_values(array_filter($parts)), 0, 2) as $part) {
            $letters .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        return $letters !== '' ? $letters : '?';
    }
}
