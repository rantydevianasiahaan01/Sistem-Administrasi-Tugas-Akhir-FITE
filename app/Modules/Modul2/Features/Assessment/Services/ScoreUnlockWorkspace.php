<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Models\User;
use App\Modules\Modul2\Features\Assessment\Data\ScoreLockStatus;
use App\Modules\Modul2\Features\Assessment\Models\ScoreSheet;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Halaman Kunci Nilai Koordinator TA (F08.9): daftar nilai terkunci per penilai dan pembukaan kunci dengan alasan.
 * Aturan buka kunci (alasan wajib, riwayat) ada di ScoreLockService; kelas ini menyimpan hasilnya ke score_sheets
 * dan score_unlocks, membatasi prodi Koordinator, lalu memberi tahu penilai.
 */
final class ScoreUnlockWorkspace
{
    public function __construct(
        private readonly ScoreLockService $locks,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * Nilai yang sudah dikirim penilai pada prodi tertentu, satu baris per penilai per jadwal (semua lembar mahasiswa digabung).
     * Baris berstatus "locked" bila ada lembar yang masih terkunci; "unlocked" bila seluruhnya sudah dibuka kembali.
     *
     * @return list<array{scheduleId: int, assessorId: int, groupId: int, groupCode: string, groupTitle: ?string, stageName: string, role: string, assessorName: string, status: ScoreLockStatus, lockedAt: string, closed: bool}>
     */
    public function rows(int $studyProgramId): array
    {
        $sheets = DB::table('score_sheets as s')
            ->join('assessment_schedules as sch', 'sch.id', '=', 's.assessment_schedule_id')
            ->join('assessment_submissions as a', 'a.id', '=', 'sch.assessment_submission_id')
            ->join('stages as t', 't.id', '=', 'a.stage_id')
            ->join('ta_groups as g', 'g.id', '=', 'a.ta_group_id')
            ->join('users as u', 'u.id', '=', 's.assessor_id')
            ->where('g.study_program_id', $studyProgramId)->whereIn('s.status', ['locked', 'unlocked'])
            ->orderBy('sch.exam_date')->orderBy('s.assessment_schedule_id')->orderBy('s.assessor_role')
            ->get(['s.assessment_schedule_id', 's.assessor_id', 's.assessor_role', 's.status', 's.submitted_at', 'g.id as group_id', 'g.official_code', 'g.current_title', 't.name as stage_name', 'u.name as assessor_name']);

        $closed = DB::table('assessment_results')->whereIn('assessment_schedule_id', $sheets->pluck('assessment_schedule_id')->unique())
            ->pluck('assessment_schedule_id')->flip();

        $rows = [];

        foreach ($sheets as $sheet) {
            $key = $sheet->assessment_schedule_id.'-'.$sheet->assessor_id;
            $status = ScoreLockStatus::from($sheet->status);

            if (! isset($rows[$key])) {
                $rows[$key] = [
                    'scheduleId' => (int) $sheet->assessment_schedule_id,
                    'assessorId' => (int) $sheet->assessor_id,
                    'groupId' => (int) $sheet->group_id,
                    'groupCode' => (string) $sheet->official_code,
                    'groupTitle' => $sheet->current_title === null ? null : (string) $sheet->current_title,
                    'stageName' => (string) $sheet->stage_name,
                    'role' => (string) $sheet->assessor_role,
                    'assessorName' => (string) $sheet->assessor_name,
                    'status' => $status,
                    'lockedAt' => (string) $sheet->submitted_at,
                    'closed' => $closed->has($sheet->assessment_schedule_id),
                ];

                continue;
            }

            $rows[$key]['status'] = $status->isLocked() ? $status : $rows[$key]['status'];
            $rows[$key]['lockedAt'] = max($rows[$key]['lockedAt'], (string) $sheet->submitted_at);
        }

        return array_values($rows);
    }

    /**
     * Temuan demo 31: ringkasan per kelompok untuk daftar awal Kunci Nilai (kelompok yang punya nilai terkirim).
     *
     * @param  list<array<string, mixed>>  $rows  hasil rows()
     * @return list<array{groupId: int, code: string, title: ?string, members: list<string>, stages: list<string>, locked: int, unlocked: int, lastLockedAt: string}>
     */
    public function groups(array $rows): array
    {
        $groups = [];

        foreach ($rows as $row) {
            $g = &$groups[$row['groupId']];
            $g ??= ['groupId' => $row['groupId'], 'code' => $row['groupCode'], 'title' => $row['groupTitle'], 'members' => [], 'stages' => [], 'locked' => 0, 'unlocked' => 0, 'lastLockedAt' => ''];
            $g['stages'][$row['stageName']] = $row['stageName'];
            $row['status']->isLocked() ? $g['locked']++ : $g['unlocked']++;
            $g['lastLockedAt'] = max($g['lastLockedAt'], $row['lockedAt']);
            unset($g);
        }

        $members = DB::table('group_members as m')->join('users as u', 'u.id', '=', 'm.student_id')
            ->whereIn('m.ta_group_id', array_keys($groups))->where('m.is_active', true)->orderBy('u.name')
            ->get(['m.ta_group_id', 'u.name'])->groupBy('ta_group_id');

        foreach ($groups as $id => $g) {
            $groups[$id]['stages'] = array_values($g['stages']);
            $groups[$id]['members'] = collect($members->get($id, []))->pluck('name')->all();
        }

        uasort($groups, static fn (array $a, array $b): int => strnatcmp($a['code'], $b['code']));

        return array_values($groups);
    }

    /**
     * Buka kunci seluruh lembar terkunci satu penilai pada satu jadwal, dengan alasan wajib dan jejak audit.
     *
     * @throws ValidationException 422 bila alasan kosong
     * @throws RuleViolationException 409 bila bukan prodi Koordinator, sidang sudah ditutup keputusan, atau tidak ada nilai terkunci
     */
    public function unlock(int $scheduleId, int $assessorId, ?string $reason, User $actor): void
    {
        $groupId = (int) DB::table('assessment_schedules as sch')->join('assessment_submissions as a', 'a.id', '=', 'sch.assessment_submission_id')
            ->where('sch.id', $scheduleId)->value('a.ta_group_id');
        $program = $groupId > 0 ? DB::table('ta_groups')->where('id', $groupId)->value('study_program_id') : null;

        if ($program === null || ! $actor->isCoordinatorOf((int) $program)) {
            throw RuleViolationException::because([new Reason('not_program_coordinator', 'Hanya Koordinator TA prodi ini yang dapat membuka kunci nilai.')]);
        }

        if (DB::table('assessment_results')->where('assessment_schedule_id', $scheduleId)->exists()) {
            throw RuleViolationException::because([new Reason('exam_closed', 'Sidang sudah ditutup oleh keputusan; kunci nilai tidak dapat dibuka.')]);
        }

        $sheets = ScoreSheet::query()->where('assessment_schedule_id', $scheduleId)->where('assessor_id', $assessorId)
            ->where('status', ScoreLockStatus::Locked->value)->get();

        if ($sheets->isEmpty()) {
            throw RuleViolationException::because([new Reason('score_not_locked', 'Penilai ini tidak memiliki nilai terkunci pada jadwal tersebut.')]);
        }

        DB::transaction(function () use ($sheets, $reason, $actor): void {
            foreach ($sheets as $sheet) {
                $record = $this->locks->unlock($sheet->status, $reason, $actor->id);

                $sheet->forceFill([
                    'status' => $record->to,
                    'decision_history' => [...($sheet->decision_history ?? []), $record->historyEntry],
                ])->save();

                $sheet->unlocks()->create([
                    'unlocked_by' => $actor->id,
                    'reason' => $record->reason,
                    'unlocked_at' => $record->unlockedAt,
                ]);
            }
        });

        $this->notifications->notify($assessorId, new NotificationData(
            type: 'score_unlocked',
            title: 'Kunci nilai dibuka',
            body: 'Koordinator TA membuka kunci nilai Anda dengan alasan: '.trim((string) $reason).' Perbaiki lalu kirim ulang nilai.',
            routeName: 'm2.exam-room.show',
            routeParams: ['schedule' => $scheduleId, 'tab' => 'pelaksanaan'],
            groupId: $groupId,
            dedupeKey: "score_unlocked:{$scheduleId}:{$assessorId}:".now()->timestamp,
        ));
    }
}
