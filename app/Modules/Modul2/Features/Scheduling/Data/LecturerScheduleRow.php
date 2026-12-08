<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Scheduling\Data;

use Carbon\CarbonImmutable;

/**
 * Satu baris "Jadwal saya" untuk Dosen (M07, HTML v6 #/m2/dsn-jadwal): jadwal terbit kelompok yang
 * dibimbing atau diuji dosen, beserta isi modal Pratinjau.
 */
final readonly class LecturerScheduleRow
{
    public const STATUS_SCHEDULED = 'terjadwal';

    public const STATUS_DONE = 'selesai';

    /**
     * @param  ?int  $scheduleId  null untuk data simulasi (Ruang Ujian dibuka per kelompok)
     * @param  'supervisor_1'|'supervisor_2'|'examiner_1'|'examiner_2'  $role
     * @param  'terjadwal'|'selesai'  $status
     * @param  list<array{name: string, nim: string}>  $members
     * @param  list<string>  $supervisors  Pembimbing 1 lalu Pembimbing 2
     */
    public function __construct(
        public ?int $scheduleId,
        public int $groupId,
        public string $groupCode,
        public ?string $groupTitle,
        public string $stageName,
        public CarbonImmutable $examDate,
        public string $timeLabel,
        public ?string $room,
        public ?string $meetingUrl,
        public string $status,
        public string $role,
        public string $roleLabel,
        public array $members,
        public array $supervisors,
        public ?string $examiner1,
        public ?string $examiner2,
        public int $fileCount,
    ) {}

    public function isDone(): bool
    {
        return $this->status === self::STATUS_DONE;
    }

    /** Penguji memakai badge kuning; pembimbing badge biru. */
    public function isExaminer(): bool
    {
        return str_starts_with($this->role, 'examiner');
    }

    /** "Selasa, 12 Januari 2027" */
    public function longDate(): string
    {
        return $this->examDate->locale('id')->translatedFormat('l, j F Y');
    }

    /** "Jadwal Seminar Proposal · TAIF-1" */
    public function modalTitle(): string
    {
        return "Jadwal {$this->stageName} · {$this->groupCode}";
    }

    /** Ruang Ujian jadwal ini; data simulasi (tanpa id jadwal) membuka Ruang Ujian kelompok. */
    public function examRoomUrl(): string
    {
        return $this->scheduleId !== null
            ? route('m2.exam-room.show', $this->scheduleId)
            : route('m2.exam-room.group', $this->groupId);
    }
}
