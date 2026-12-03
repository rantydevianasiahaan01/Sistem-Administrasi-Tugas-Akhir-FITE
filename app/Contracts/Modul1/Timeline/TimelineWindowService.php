<?php

declare(strict_types=1);

// Disalin apa adanya dari Spesifikasi Kontrak Publik Modul 1 v1.0 (30 Nov 2026) §3.
// Bila berkas ini sudah ada di repo (pekerjaan F3), pakai yang di repo.

namespace App\Contracts\Modul1\Timeline;

use App\Contracts\Modul1\Common\ResourceNotFoundException;
use DateTimeImmutable;

interface TimelineWindowService
{
    /**
     * Kegiatan utama tahap (kegiatan pertama bertipe `ta_activity` pada tahap itu)
     * di periode kelompok.
     *
     * @throws ResourceNotFoundException tahap tanpa kegiatan di timeline
     */
    public function windowForStage(int $groupId, int $stageId, ?DateTimeImmutable $at = null): ActivityWindow;

    /** @return list<ActivityWindow> semua kegiatan pada tahap itu, urut minggu */
    public function activitiesForStage(int $groupId, int $stageId): array;

    public function isOpen(int $groupId, int $stageId, ?DateTimeImmutable $at = null): bool;

    /** @throws WindowClosedException */
    public function assertOpen(int $groupId, int $stageId, ?DateTimeImmutable $at = null): void;

    /** @return list<ActivityWindow> kegiatan prodi yang beririsan dengan rentang (untuk kalender) */
    public function between(int $periodId, DateTimeImmutable $from, DateTimeImmutable $to): array;
}
