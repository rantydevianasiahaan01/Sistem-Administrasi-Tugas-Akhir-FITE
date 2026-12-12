<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Contracts\Guidance;

use App\Contracts\Modul1\Groups\GroupSummary;
use App\Modules\Modul1\Contracts\Workspace\RoomActor;

/**
 * Kontrak internal Modul 1 (disediakan Guidance, dipakai Readiness, Monitoring, dan Workspace): bimbingan valid per
 * mahasiswa (FR-M04-05), status formulir bimbingan per fase (FR-M04-07), dan ringkasan untuk tab Ringkasan ruang kelompok.
 */
interface GuidanceProgressReader
{
    /** MoM disetujui Pembimbing Utama (tidak dibatalkan) dengan mahasiswa tercatat hadir. */
    public function validCount(int $groupId, int $studentId): int;

    /** Seperti validCount, hanya MoM dengan tanggal pertemuan setelah $since (syarat kesiapan maju per tahap). Null = semua. */
    public function validCountSince(int $groupId, int $studentId, ?\DateTimeImmutable $since): int;

    /** Formulir bimbingan fase (`ta_1`/`ta_2`) mahasiswa sudah disetujui Koordinator. */
    public function formApproved(int $groupId, int $studentId, string $phase): bool;

    /**
     * Antrean per kelompok: formulir menunggu validasi, MoM tervalidasi (dapat dibatalkan), MoM menunggu Pembimbing 1
     * (`moms_pending`), dan MoM menunggu validasi Koordinator TA (`moms_waiting`).
     *
     * @param  list<int>  $groupIds
     * @return array<int, array{forms_pending:int, moms_approved:int, moms_pending:int, moms_waiting:int}>
     */
    public function coordinatorQueue(array $groupIds): array;

    /** Kode MoM disetujui pada minggu ke-n (rujukan pengisian LA, FR-M04-12), mis. ['#03-04']. @return list<string> */
    public function approvedMomCodes(int $groupId, int $week): array;

    /** Tanggal MoM disetujui terakhir kelompok (untuk pemantauan kelompok tidak aktif). */
    public function lastApprovedMeeting(int $groupId): ?\DateTimeImmutable;

    /**
     * Progres bimbingan valid tiap anggota terhadap batas minimum kelompok (tab Ringkasan ruang kelompok).
     *
     * @return list<array{student_id:int, name:string, username:string, valid_count:int, minimum:int, semester_minimum:int, semester_label:string}>
     */
    public function groupProgress(GroupSummary $group): array;

    /**
     * Jadwal bimbingan terkonfirmasi berikutnya (paling dekat dari sekarang), atau null.
     *
     * @return array{scheduled_at:\DateTimeImmutable, mode:string, location:string, agenda:string}|null
     */
    public function nextSession(int $groupId): ?array;

    /** Jumlah jadwal dan MoM yang menunggu tindakan aktor (lencana tab Bimbingan & MoM). */
    public function pendingFor(RoomActor $actor): int;
}
