<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Scheduling\Data;

use Carbon\CarbonImmutable;

/**
 * Posisi penjadwalan satu pengajuan yang sudah lolos approval akhir Koordinator TA (M07):
 *
 *  - waiting_coordinator : belum ada assessment_schedules → "Menunggu Jadwal Koordinator".
 *  - waiting_baaf        : hari & jam sudah ditetapkan Koordinator (drafted / venue_set) → "Menunggu Ruang & Zoom BAAF".
 *  - published           : jadwal terbit (ruang/Zoom sudah ada) → "Terjadwal · dipublikasikan".
 */
final readonly class SchedulingProgress
{
    public const WAITING_COORDINATOR = 'waiting_coordinator';

    public const WAITING_BAAF = 'waiting_baaf';

    public const PUBLISHED = 'published';

    /**
     * @param  'waiting_coordinator'|'waiting_baaf'|'published'  $state
     */
    public function __construct(
        public string $state,
        public ?CarbonImmutable $examDate = null,
        public ?string $timeLabel = null,
        public ?CarbonImmutable $timeSetAt = null,
        public ?string $room = null,
    ) {}

    public static function waitingCoordinator(): self
    {
        return new self(self::WAITING_COORDINATOR);
    }

    public function badgeLabel(): string
    {
        return match ($this->state) {
            self::WAITING_COORDINATOR => 'Menunggu Jadwal Koordinator',
            self::WAITING_BAAF => 'Menunggu Ruang & Zoom BAAF',
            default => 'Terjadwal · dipublikasikan',
        };
    }

    public function isPublished(): bool
    {
        return $this->state === self::PUBLISHED;
    }

    /** "Selasa, 12 Januari 2027 · 13.00–15.00 WIB" (catatan riwayat "Menetapkan jadwal"). */
    public function scheduleLabel(): ?string
    {
        if ($this->examDate === null) {
            return null;
        }

        $date = $this->examDate->locale('id')->translatedFormat('l, j F Y');

        return $this->timeLabel !== null ? "{$date} · {$this->timeLabel}" : $date;
    }
}
