<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Contracts\Guidance;

/**
 * Kontrak internal Modul 1 (disediakan Guidance, dipakai Readiness dan Monitoring): bimbingan valid per mahasiswa
 * (FR-M04-05) dan status formulir bimbingan per fase (FR-M04-07).
 */
interface GuidanceProgressReader
{
    /** MoM disetujui Pembimbing Utama (tidak dibatalkan) dengan mahasiswa tercatat hadir. */
    public function validCount(int $groupId, int $studentId): int;

    /** Formulir bimbingan fase (`ta_1`/`ta_2`) mahasiswa sudah disetujui Koordinator. */
    public function formApproved(int $groupId, int $studentId, string $phase): bool;

    /**
     * Antrean Koordinator per kelompok: formulir menunggu validasi dan MoM disetujui yang dapat dibatalkan.
     *
     * @param  list<int>  $groupIds
     * @return array<int, array{forms_pending:int, moms_approved:int}>
     */
    public function coordinatorQueue(array $groupIds): array;

    /** Tanggal MoM disetujui terakhir kelompok (untuk pemantauan kelompok tidak aktif). */
    public function lastApprovedMeeting(int $groupId): ?\DateTimeImmutable;
}
