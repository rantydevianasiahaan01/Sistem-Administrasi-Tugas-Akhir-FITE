<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Scheduling\Data;

use App\Modules\Modul2\Features\Scheduling\Services\StudentScheduleService;
use Carbon\CarbonImmutable;

/**
 * Satu pengajuan seminar/sidang pada halaman Penjadwalan Koordinator TA (M07, Figma K13, K29–K31):
 * baris "Perlu dijadwalkan" (belum ada assessment_schedules) atau "Sudah dijadwalkan", sekaligus isi
 * tampilan detail "Tetapkan tanggal dan jam".
 */
final readonly class CoordinatorScheduleItem
{
    /**
     * @param  int  $submissionId  id assessment_submissions; negatif untuk data simulasi
     * @param  'sempro'|'ta1'|'semhas'|'ta2'  $tab
     * @param  list<array{name: string, nim: string, class: ?string, initials: string}>  $members
     * @param  ?string  $startTime  "HH:MM"
     * @param  ?string  $endTime  "HH:MM"
     * @param  ?string  $scheduleStatus  drafted|venue_set|published, null bila belum dijadwalkan
     */
    public function __construct(
        public int $submissionId,
        public int $groupId,
        public string $groupCode,
        public string $programCode,
        public string $title,
        public ?string $field,
        public array $members,
        public ?string $supervisor1,
        public ?string $supervisor2,
        public ?string $examiner1,
        public ?string $examiner2,
        public string $stageName,
        public string $tab,
        public ?CarbonImmutable $approvedAt,
        public ?int $scheduleId = null,
        public ?CarbonImmutable $examDate = null,
        public ?string $startTime = null,
        public ?string $endTime = null,
        public ?string $room = null,
        public ?string $meetingUrl = null,
        public ?string $scheduleStatus = null,
        public ?CarbonImmutable $timeSetAt = null,
        public ?int $roomId = null,
    ) {}

    /** Salinan dengan ruang, tautan Zoom, status, dan waktu penetapan Koordinator lain (dipakai data simulasi BAAF). */
    public function withVenue(?int $roomId, ?string $room, ?string $meetingUrl, ?string $scheduleStatus, ?CarbonImmutable $timeSetAt): self
    {
        return new self(
            $this->submissionId, $this->groupId, $this->groupCode, $this->programCode, $this->title, $this->field, $this->members,
            $this->supervisor1, $this->supervisor2, $this->examiner1, $this->examiner2, $this->stageName, $this->tab, $this->approvedAt,
            $this->scheduleId, $this->examDate, $this->startTime, $this->endTime, $room, $meetingUrl, $scheduleStatus, $timeSetAt, $roomId,
        );
    }

    public function isSimulated(): bool
    {
        return $this->submissionId < 0;
    }

    /** Sudah ada jadwal (hari & jam) dari Koordinator TA. */
    public function isScheduled(): bool
    {
        return $this->scheduleStatus !== null;
    }

    public function isPublished(): bool
    {
        return $this->scheduleStatus === 'published';
    }

    /** waiting_coordinator | waiting_baaf | published (SchedulingProgress). */
    public function state(): string
    {
        return match (true) {
            ! $this->isScheduled() => SchedulingProgress::WAITING_COORDINATOR,
            $this->isPublished() => SchedulingProgress::PUBLISHED,
            default => SchedulingProgress::WAITING_BAAF,
        };
    }

    public function statusLabel(): string
    {
        return match ($this->state()) {
            SchedulingProgress::WAITING_COORDINATOR => 'Menunggu Jadwal Koordinator',
            SchedulingProgress::WAITING_BAAF => 'Menunggu Ruang & Zoom BAAF',
            default => 'Terjadwal',
        };
    }

    /** Tone x-ui.badge-status. */
    public function statusTone(): string
    {
        return $this->isPublished() ? 'cyan' : 'info';
    }

    public function memberNames(): string
    {
        return implode(', ', array_column($this->members, 'name'));
    }

    /** "6 Januari 2027 · 10.40 WIB" */
    public function approvedLabel(): string
    {
        if ($this->approvedAt === null) {
            return '—';
        }

        return $this->approvedAt->setTimezone(StudentScheduleService::ZONE)->locale('id')->translatedFormat('j F Y · H.i').' WIB';
    }

    /** Kolom "Dijadwalkan Koordinator" (BAAF): "8 Januari 2027 · 11.18 WIB". */
    public function timeSetLabel(): string
    {
        if ($this->timeSetAt === null) {
            return '—';
        }

        return $this->timeSetAt->setTimezone(StudentScheduleService::ZONE)->locale('id')->translatedFormat('j F Y · H.i').' WIB';
    }

    /** "Selasa, 12 Januari 2027" */
    public function examDateLabel(): string
    {
        return $this->examDate?->locale('id')->translatedFormat('l, j F Y') ?? '—';
    }

    /** "13.00–15.00 WIB" */
    public function timeLabel(): string
    {
        return $this->startTime !== null ? StudentScheduleService::timeLabel($this->startTime, $this->endTime) : '—';
    }

    /** Kolom "Jadwal" daftar Sudah dipublikasikan (BAAF): "Selasa, 12 Januari 2027 · 13.00–15.00 WIB · GD421". */
    public function publishedLabel(): string
    {
        if ($this->examDate === null || $this->startTime === null) {
            return '—';
        }

        $venue = match (true) {
            $this->room !== null && $this->room !== '' => $this->room,
            $this->meetingUrl !== null && $this->meetingUrl !== '' => 'Daring (Zoom)',
            default => 'Ruang belum ditetapkan',
        };

        return $this->examDateLabel().' · '.$this->timeLabel()." · {$venue}";
    }

    /**
     * Kolom "Jadwal" pada daftar Sudah dijadwalkan:
     *  - menunggu BAAF : "Selasa, 12 Januari 2027 · 13.00–15.00 WIB · menunggu BAAF"
     *  - terbit        : "Selasa, 12 Jan 2027 · 08.00–10.00 WIB · GD421"
     */
    public function scheduleLabel(): string
    {
        if ($this->examDate === null || $this->startTime === null) {
            return '—';
        }

        $time = StudentScheduleService::timeLabel($this->startTime, $this->endTime);

        if (! $this->isPublished()) {
            return $this->examDate->locale('id')->translatedFormat('l, j F Y')." · {$time} · menunggu BAAF";
        }

        $venue = match (true) {
            $this->room !== null && $this->room !== '' => $this->room,
            $this->meetingUrl !== null && $this->meetingUrl !== '' => 'Daring (Zoom)',
            default => 'Ruang belum ditetapkan',
        };

        return $this->examDate->locale('id')->translatedFormat('l, j M Y')." · {$time} · {$venue}";
    }
}
