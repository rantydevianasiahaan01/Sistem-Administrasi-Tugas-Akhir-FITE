<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Scheduling\Data;

use Carbon\CarbonImmutable;

/**
 * Satu kartu jadwal seminar/sidang yang sudah terbit untuk mahasiswa (M07, HTML v6 #/m2/mhs-jadwal).
 */
final readonly class ScheduleCard
{
    public const STATUS_SCHEDULED = 'terjadwal';

    public const STATUS_DONE = 'selesai';

    /**
     * @param  list<string>  $supervisors  Pembimbing 1 lalu Pembimbing 2
     * @param  'terjadwal'|'selesai'  $status
     */
    public function __construct(
        public string $stageName,
        public CarbonImmutable $examDate,
        public string $timeLabel,
        public ?string $room,
        public ?string $meetingUrl,
        public ?string $examiner1,
        public ?string $examiner2,
        public array $supervisors,
        public string $status,
    ) {}

    public function isDone(): bool
    {
        return $this->status === self::STATUS_DONE;
    }

    /** "SELASA" */
    public function dayLabel(): string
    {
        return mb_strtoupper($this->examDate->locale('id')->translatedFormat('l'));
    }

    /** "12" */
    public function dayNumber(): string
    {
        return $this->examDate->format('j');
    }

    /** "Januari 2027" */
    public function monthYear(): string
    {
        return $this->examDate->locale('id')->translatedFormat('F Y');
    }

    /** "Selasa, 12 Januari 2027" */
    public function longDate(): string
    {
        return $this->examDate->locale('id')->translatedFormat('l, j F Y');
    }
}
