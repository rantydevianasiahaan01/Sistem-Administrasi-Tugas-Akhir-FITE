<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Progress;

use DateTimeImmutable;

interface ProgressReader
{
    /** null bila mahasiswa belum dipetakan ke kelompok */
    public function forStudent(int $userId): ?GroupProgress;

    /** @return list<GroupProgress> kelompok bimbingan dan ujian dosen */
    public function forLecturer(int $userId): array;

    /** @return list<GroupProgress> */
    public function forCoordinator(int $studyProgramId, ?int $periodId = null, ?int $stageId = null): array;

    /** @return list<CalendarEvent> bimbingan terkonfirmasi dan kegiatan timeline untuk pengguna */
    public function calendarFor(int $userId, DateTimeImmutable $from, DateTimeImmutable $to): array;
}
