<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Progress\Services;

use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Contracts\Modul1\Progress\GroupProgress;
use App\Contracts\Modul1\Progress\ProgressReader;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Dashboard Koordinator TA (F12.3) dan peringatan dini (F12.5), Figma K11.
 *
 * Progres bimbingan dibaca dari API Modul 1 (ProgressReader); status tahap dari pengajuan asesmen
 * Modul 2. Bila API Modul 1 gagal, data terakhir yang tersimpan ditampilkan beserta waktunya (AC-F12.3-03).
 */
final class CoordinatorDashboardService
{
    private const CACHE_TTL_DAYS = 7;

    public function __construct(
        private readonly ProgressReader $progress,
        private readonly GroupAccessGate $groups,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * @return array{rows: list<array<string, mixed>>, kpis: array<string, int>, warnings: list<array<string, mixed>>, stale: ?string}
     */
    public function forProgram(int $studyProgramId, ?CarbonImmutable $today = null): array
    {
        $today ??= CarbonImmutable::now('Asia/Jakarta');
        $cacheKey = "m2.progress.koordinator.{$studyProgramId}";
        $stale = null;

        try {
            $rows = $this->buildRows($studyProgramId, $today);
            Cache::put($cacheKey, ['rows' => $rows, 'at' => $today->toIso8601String()], now()->addDays(self::CACHE_TTL_DAYS));
        } catch (Throwable $e) {
            Log::warning('Dashboard Koordinator: API Modul 1 tidak merespons, memakai data tersimpan.', ['error' => $e->getMessage()]);
            $cached = Cache::get($cacheKey);
            $rows = $cached['rows'] ?? [];
            $stale = isset($cached['at'])
                ? CarbonImmutable::parse($cached['at'])->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y · H.i').' WIB'
                : 'belum ada data tersimpan';
        }

        $warnings = array_values(array_filter($rows, fn (array $r): bool => $r['flag'] !== null));

        return [
            'rows' => $rows,
            'warnings' => $warnings,
            'stale' => $stale,
            'kpis' => [
                'aktif' => count($rows),
                'menungguApproval' => count(array_filter($rows, fn (array $r): bool => $r['statusKey'] === 'supervisor_approved')),
                'terjadwal' => count(array_filter($rows, fn (array $r): bool => $r['statusKey'] === 'scheduled')),
                'peringatan' => count($warnings),
            ],
        ];
    }

    /**
     * Kirim pengingat ke anggota dan pembimbing kelompok (F12.5). Hanya kelompok di prodi Koordinator.
     */
    public function remind(int $studyProgramId, int $groupId): bool
    {
        $summary = $this->groups->summary($groupId);
        if ($summary->studyProgramId !== $studyProgramId) {
            return false;
        }

        $row = collect($this->forProgram($studyProgramId)['rows'])->firstWhere('groupId', $groupId);
        if ($row === null || $row['flag'] === null) {
            return false;
        }

        $this->notifications->notifyGroup($groupId, [GroupRole::Member, GroupRole::PrimarySupervisor], new NotificationData(
            type: 'm2.peringatan_dini',
            title: "Peringatan dari Koordinator TA · {$summary->officialCode}",
            body: $row['flag']['text'],
            routeName: 'm2.overview',
            groupId: $groupId,
            dedupeKey: "m2.peringatan_dini.{$groupId}.".CarbonImmutable::now('Asia/Jakarta')->toDateString(),
        ));

        return true;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildRows(int $studyProgramId, CarbonImmutable $today): array
    {
        $progress = $this->progress->forCoordinator($studyProgramId);
        $ids = array_map(fn (GroupProgress $p): int => $p->groupId, $progress);
        if ($ids === []) {
            return [];
        }

        $submissions = DB::table('assessment_submissions as sub')
            ->join('stages as st', 'st.id', '=', 'sub.stage_id')
            ->whereIn('sub.ta_group_id', $ids)
            ->where('sub.status', '<>', 'retake_required')
            ->orderByDesc('st.order')->orderByDesc('sub.id')
            ->get(['sub.ta_group_id', 'sub.status', 'st.name as stage'])
            ->unique('ta_group_id')->keyBy('ta_group_id');

        $overdue = DB::table('revisions')->whereIn('ta_group_id', $ids)->where('status', 'in_progress')
            ->get(['ta_group_id', 'due_date'])->keyBy('ta_group_id');

        $graduated = DB::table('graduation_letters')->whereIn('ta_group_id', $ids)->where('type', 'skl')
            ->distinct()->pluck('ta_group_id')->all();

        $rows = [];
        foreach ($progress as $p) {
            $summary = $this->groups->summary($p->groupId);
            $rows[] = $this->row($p, $summary, $submissions->get($p->groupId), $overdue->get($p->groupId), in_array($p->groupId, $graduated, true), $today);
        }

        usort($rows, fn (array $a, array $b): int => strnatcasecmp($a['code'], $b['code']));

        return $rows;
    }

    /**
     * @return array<string, mixed>
     */
    private function row(GroupProgress $p, GroupSummary $s, ?object $submission, ?object $revision, bool $graduated, CarbonImmutable $today): array
    {
        $primary = collect($s->lecturers)->first(fn ($l) => $l->role === GroupRole::PrimarySupervisor);
        $valid = $p->guidance->validCount;
        $min = $p->guidance->minimum;
        $guidanceOk = $valid >= $min;

        [$statusKey, $status, $stage] = match (true) {
            $graduated => ['graduated', 'Lulus · SKL terbit', 'Nilai akhir & kelulusan'],
            $revision !== null => ['revision', 'Revisi', $submission->stage ?? 'Seminar Proposal'],
            $submission !== null => [$submission->status, self::statusLabel($submission->status), $submission->stage],
            default => [$guidanceOk ? 'ready' : 'not_ready', $guidanceOk ? 'Siap diajukan' : 'Belum siap maju', 'Seminar Proposal'],
        };

        $flag = null;
        if ($revision !== null && CarbonImmutable::parse($revision->due_date, 'Asia/Jakarta')->startOfDay()->lt($today->startOfDay())) {
            $days = (int) CarbonImmutable::parse($revision->due_date, 'Asia/Jakarta')->startOfDay()->diffInDays($today->startOfDay());
            $flag = ['level' => 'danger', 'text' => "Revisi lewat tenggat {$days} hari · eskalasi ke Koordinator"];
        } elseif ($primary === null && ! $graduated) {
            $flag = ['level' => 'warning', 'text' => "Belum memiliki pembimbing · bimbingan {$valid}/{$min}"];
        } elseif (! $guidanceOk && in_array($statusKey, ['ready', 'not_ready', 'gate_failed'], true)) {
            $flag = ['level' => 'warning', 'text' => "Kurang bimbingan · {$valid}/{$min}"];
        }

        return [
            'groupId' => $p->groupId,
            'code' => $s->officialCode,
            'title' => $s->currentTitle ?? $p->currentTitle ?? '—',
            'members' => array_map(fn ($m) => $m->name, $s->members),
            'supervisor' => $primary?->name,
            'stage' => $stage,
            'statusKey' => $statusKey,
            'status' => $status,
            'guidance' => "{$valid}/{$min}",
            'flag' => $flag,
        ];
    }

    private static function statusLabel(string $status): string
    {
        return match ($status) {
            'submitted', 'gate_passed' => 'Menunggu Pembimbing',
            'gate_failed' => 'Belum siap maju',
            'supervisor_approved' => 'Menunggu Approval Koordinator',
            'ready_to_schedule' => 'Siap dijadwalkan',
            'scheduled' => 'Terjadwal',
            'completed' => 'Selesai',
            'rejected' => 'Ditolak',
            default => $status,
        };
    }
}
