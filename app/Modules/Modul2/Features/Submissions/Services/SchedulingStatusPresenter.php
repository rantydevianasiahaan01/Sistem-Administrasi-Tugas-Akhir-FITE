<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Submissions\Services;

use App\Modules\Modul2\Features\Scheduling\Data\SchedulingProgress;
use App\Modules\Modul2\Features\Scheduling\Services\StudentScheduleService;
use App\Modules\Modul2\Features\Submissions\Data\AssessmentSubmissionRecord;
use App\Modules\Modul2\Features\Submissions\Data\StageViewItem;
use App\Modules\Modul2\Features\Submissions\Data\SubmissionHistoryEntry;
use DateTimeImmutable;

/**
 * Status penjadwalan (M07) pada halaman Pengajuan Seminar/Sidang mahasiswa:
 * setelah approval akhir Koordinator TA, pengajuan menunggu jadwal Koordinator lalu ruang & Zoom BAAF.
 *
 * Juga menyiapkan pratinjau lokal ?simulasi=menunggu-jadwal|menunggu-baaf&tahap=sempro|ta1|semhas|ta2
 * (HTML v6 #/m2/mhs-ajuan) tanpa menyentuh data pengajuan asli.
 */
final class SchedulingStatusPresenter
{
    public const SIM_WAITING_COORDINATOR = 'menunggu-jadwal';

    public const SIM_WAITING_BAAF = 'menunggu-baaf';

    /** ID tahap virtual untuk tab simulasi (tidak bentrok dengan ID tahap asli). */
    private const SIM_STAGE_ID_BASE = 9001;

    public function __construct(private readonly StudentScheduleService $schedules) {}

    public static function isSimulation(string $simulasi): bool
    {
        return app()->environment(['local', 'testing'])
            && in_array(strtolower(trim($simulasi)), [self::SIM_WAITING_COORDINATOR, self::SIM_WAITING_BAAF], true);
    }

    public static function simulationStageKey(string $tahap): string
    {
        return StudentScheduleService::stageKey($tahap) ?? 'sempro';
    }

    /**
     * Tab 4 tahap simulasi: tahap sebelum tahap aktif "selesai", tahap aktif "aktif", sisanya terkunci.
     *
     * @return list<StageViewItem>
     */
    public function simulationStages(string $tahap): array
    {
        $activeIndex = array_search(self::simulationStageKey($tahap), StudentScheduleService::STAGE_KEYS, true);

        $stages = [];
        foreach (StudentScheduleService::STAGE_KEYS as $i => $key) {
            $s = StudentScheduleService::SAMPLE_STAGES[$key];
            $stages[] = new StageViewItem(
                id: self::SIM_STAGE_ID_BASE + $i,
                name: $s['name'],
                order: $i + 1,
                phaseCode: $s['phase'],
                phaseLabel: $s['phase'] === 'ta_2' ? 'TA-II' : 'TA-I',
                state: $i < $activeIndex ? 'completed' : ($i === $activeIndex ? 'active' : 'locked'),
                isBackedByContract: false,
                approvalChain: [],
            );
        }

        return $stages;
    }

    /** "Ganjil 2026/2027" (TA-I) atau "Genap 2026/2027" (TA-II) untuk tahap simulasi. */
    public function simulationSemesterLabel(StageViewItem $stage): string
    {
        return ($stage->phaseCode === 'ta_2' ? 'Genap' : 'Ganjil').' 2026/2027';
    }

    public function simulationProgress(string $simulasi, string $tahap): SchedulingProgress
    {
        return $this->schedules->sampleProgress(
            self::simulationStageKey($tahap),
            strtolower(trim($simulasi)) === self::SIM_WAITING_BAAF,
        );
    }

    /**
     * Riwayat pengajuan contoh (terbaru di atas) sesuai HTML v6.
     *
     * @return list<SubmissionHistoryEntry>
     */
    public function simulationHistory(string $tahap, SchedulingProgress $progress): array
    {
        $s = StudentScheduleService::SAMPLE_STAGES[self::simulationStageKey($tahap)];
        $at = static fn (string $wib): DateTimeImmutable => StudentScheduleService::at($wib)->toDateTimeImmutable();

        $entries = [];
        if ($progress->timeSetAt !== null) {
            $entries[] = new SubmissionHistoryEntry(1, 'Koordinator', '', 'Menetapkan jadwal', 'info', $progress->timeSetAt->toDateTimeImmutable(), $progress->scheduleLabel());
        }

        return [
            ...$entries,
            new SubmissionHistoryEntry(1, 'Koordinator', '', 'Approval akhir', 'success', $at($s['approved'])),
            new SubmissionHistoryEntry(1, 'Pembimbing', '', 'Menyetujui Layak/Siap Maju', 'success', $at($s['supervisor']), 'Proposal layak maju sesuai hasil bimbingan.'),
            new SubmissionHistoryEntry(1, 'Mahasiswa', '', 'Mengajukan '.$s['name'], 'info', $at($s['submitted']), 'Berkas siap untuk diajukan'),
        ];
    }

    /** Posisi penjadwalan asli untuk pengajuan yang sudah disetujui Koordinator TA. */
    public function progressFor(int $groupId, int $stageId): SchedulingProgress
    {
        return $this->schedules->progressFor($groupId, $stageId);
    }

    /**
     * Melengkapi riwayat asli dengan entri M07: penetapan jadwal oleh Koordinator TA. Terbaru di atas.
     * Dosen penguji tidak dicatat sebagai riwayat: penugasan dilakukan di Modul 1, bukan langkah pengajuan.
     *
     * @param  list<SubmissionHistoryEntry>  $history
     * @return list<SubmissionHistoryEntry>
     */
    public function augmentHistory(array $history, AssessmentSubmissionRecord $submission, SchedulingProgress $progress, ?string $examiner1, ?string $examiner2): array
    {
        if ($progress->timeSetAt !== null) {
            $history[] = new SubmissionHistoryEntry($submission->cycle, 'Koordinator', 'Koordinator TA', 'Menetapkan jadwal', 'info', $progress->timeSetAt->toDateTimeImmutable(), $progress->scheduleLabel());
        }

        usort($history, static fn (SubmissionHistoryEntry $a, SubmissionHistoryEntry $b): int => $b->occurredAt <=> $a->occurredAt);

        return $history;
    }
}
