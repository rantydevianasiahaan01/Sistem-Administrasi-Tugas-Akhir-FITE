<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Contracts\WeeklyReports;

use App\Contracts\Modul1\Groups\GroupSummary;
use App\Modules\Modul1\Contracts\Workspace\RoomActor;

/** Kontrak internal Modul 1 (disediakan WeeklyReports, dipakai Monitoring dan ruang kelompok): ringkasan LA mingguan per kelompok. */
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
     * Antrean per kelompok: LA menunggu Pembimbing 1 (`pending`), menunggu validasi Koordinator TA (`waiting`),
     * belum diberi feedback, dan terlambat.
     *
     * @param  list<int>  $groupIds
     * @return array<int, array{pending:int, waiting:int, without_feedback:int, late:int}>
     */
    public function coordinatorQueue(array $groupIds): array;

    /** Jumlah LA kelompok yang sudah divalidasi Koordinator TA (syarat kesiapan maju); $since: hanya minggu yang dimulai setelahnya. */
    public function validatedCount(int $groupId, ?\DateTimeImmutable $since = null): int;

    /** Jumlah LA yang menunggu tindakan aktor (lencana tab LA Mingguan di ruang kelompok). */
    public function pendingFor(RoomActor $actor): int;
}
