<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Contracts\WeeklyReports;

use App\Contracts\Modul1\Groups\GroupSummary;

/** Kontrak internal Modul 1 (disediakan WeeklyReports, dipakai Monitoring): ringkasan LA mingguan per kelompok. */
interface WeeklyReportReader
{
    /** Minggu berjalan periode kelompok (minggu ke-1 = minggu mulai periode). */
    public function currentWeek(GroupSummary $group): int;

    /** Waktu unggah LA terakhir yang tidak dibatalkan. */
    public function lastSubmittedAt(int $groupId): ?\DateTimeImmutable;

    /**
     * Minggu yang sudah lewat tenggat tetapi LA-nya belum ada / dikembalikan / dibatalkan (FR-M04-15 AC2).
     *
     * @return list<int>
     */
    public function missingWeeks(GroupSummary $group): array;

    /**
     * Antrean Koordinator per kelompok.
     *
     * @param  list<int>  $groupIds
     * @return array<int, array{pending:int, without_feedback:int, late:int}>
     */
    public function coordinatorQueue(array $groupIds): array;
}
