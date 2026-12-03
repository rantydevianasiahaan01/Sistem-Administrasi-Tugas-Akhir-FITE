<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Fakes;

use App\Contracts\Modul1\Groups\GroupRole;
use DateInterval;
use DateTimeImmutable;

/**
 * Data contoh bersama untuk semua Fake (Spesifikasi Kontrak v1.0 §5.3).
 * ContractSampleSeeder (S-10.6) wajib memakai id yang sama.
 *
 * Prodi 1 (S1IF), periode aktif 1 (2026/2027), tahap 1 = Seminar Proposal (ta_1),
 * tahap 2 = Sidang TA-II (ta_2).
 *
 *  - Kelompok 1 TAIF-1: pembimbing dipublikasikan, bimbingan 8/8, dokumen disetujui,
 *    Turnitin/GenAI lulus, siap maju, jendela Normal terbuka.
 *  - Kelompok 2 TAIF-2: bimbingan 6/8, Turnitin belum divalidasi, belum siap (2 alasan).
 *  - Kelompok 3 TAIF-3: pembimbing BELUM dipublikasikan, belum punya penguji.
 *  - Kelompok 4 TAIF-4: sudah punya penguji; pengajuan Sidang TA-II (tahap 2) berada
 *    di jendela Tambahan (Normal sudah tutup).
 *
 * Jendela timeline berlaku per periode dan tahap untuk semua kelompok (sama dengan
 * WindowService asli): tahap 1 Normal terbuka; tahap 2 Normal tutup, Tambahan terbuka.
 * Tanggal ditambatkan ke hari ini, supaya fase "sekarang" tetap sama kapan pun tes
 * dijalankan; geser $at untuk menguji fase lain.
 */
final class SampleData
{
    public const STUDY_PROGRAM_ID = 1;

    public const PERIOD_ID = 1;

    public const STAGE_SEMPRO = 1;

    public const STAGE_SIDANG = 2;

    // Pengguna contoh (id tetap)
    public const M1 = 1;

    public const M2 = 2;

    public const M3 = 3;

    public const M4 = 4;

    public const M5 = 5;

    public const M6 = 6;

    public const M7 = 7;

    public const M8 = 8;

    public const M9 = 9;

    public const D1 = 101;

    public const D2 = 102;

    public const D3 = 103;

    public const D4 = 104;

    public const K1 = 201;

    public const B1 = 301;

    public const GUIDANCE_MINIMUM = 8;

    /** program_configurations.parameters prodi 1 (Rancangan Skema Konfigurasi v2.0 Tabel 4.1). */
    public const PARAMETERS = [
        'max_group_members' => 3, 'co_supervisor_count' => 1,
        'min_guidance' => ['count' => self::GUIDANCE_MINIMUM, 'per' => 'semester'], 'lecturer_quota' => null,
        'inactive_weeks_n' => 2, 'la_frequency' => 'weekly', 'la_deadline' => ['day' => 'fri', 'time' => '23:59'],
        'timeline_weeks' => ['first' => 1, 'last' => 22], 'extra_window_label' => 'Tambahan',
        'group_code_format' => 'TA{code}-{period}-{seq:02}',
    ];

    /** @var array<int, array{name: string, username: string}> */
    public const USERS = [
        self::M1 => ['name' => 'Nadia Siregar', 'username' => '11s22001'],
        self::M2 => ['name' => 'Kevin Situmorang', 'username' => '11s22017'],
        self::M3 => ['name' => 'Clara Simanjuntak', 'username' => '11s22031'],
        self::M4 => ['name' => 'Yosua Pardede', 'username' => '11s22004'],
        self::M5 => ['name' => 'Grace Hutapea', 'username' => '11s22005'],
        self::M6 => ['name' => 'Daniel Napitupulu', 'username' => '11s22006'],
        self::M7 => ['name' => 'Sarah Manurung', 'username' => '11s22007'],
        self::M8 => ['name' => 'Rafael Sinaga', 'username' => '11s22008'],
        self::M9 => ['name' => 'Tiur Simbolon', 'username' => '11s22009'],
        self::D1 => ['name' => 'Dr. Rina Siregar, S.T., M.T.', 'username' => 'rina.siregar'],
        self::D2 => ['name' => 'Andreas Hutabarat, S.T., M.Eng.', 'username' => 'andreas.hutabarat'],
        self::D3 => ['name' => 'Maria Tambunan, S.Kom., M.Kom.', 'username' => 'maria.tambunan'],
        self::D4 => ['name' => 'Samuel Lubis, S.T., M.Sc.', 'username' => 'samuel.lubis'],
        self::K1 => ['name' => 'Koordinator TA IF', 'username' => 'koordinator.if'],
        self::B1 => ['name' => 'Maya Simanjuntak', 'username' => 'baaf.fite'],
    ];

    /** Dosen aktif prodi 1 (calon penguji diambil dari sini). */
    public const LECTURERS = [self::D1, self::D2, self::D3, self::D4];

    /**
     * Kelompok contoh. `examiners` = [penguji 1, penguji 2] atau null.
     *
     * @var array<int, array{
     *     name: string, code: string, title: ?string, room: string, published: bool,
     *     members: list<int>, primary: int, secondary: int, examiners: ?array{0: int, 1: int},
     *     guidance: int, missing_reports: int, inactive: bool
     * }>
     */
    public const GROUPS = [
        1 => [
            'name' => 'Kelompok 1', 'code' => 'TAIF-1', 'title' => 'Sistem Monitoring Kualitas Air',
            'room' => 'c', 'published' => true, 'members' => [self::M1, self::M2, self::M3],
            'primary' => self::D1, 'secondary' => self::D2, 'examiners' => null,
            'guidance' => 8, 'missing_reports' => 0, 'inactive' => false,
        ],
        2 => [
            'name' => 'Kelompok 2', 'code' => 'TAIF-2', 'title' => 'Aplikasi Presensi Berbasis QR',
            'room' => 'b', 'published' => true, 'members' => [self::M4, self::M5],
            'primary' => self::D1, 'secondary' => self::D2, 'examiners' => null,
            'guidance' => 6, 'missing_reports' => 2, 'inactive' => false,
        ],
        3 => [
            'name' => 'Kelompok 3', 'code' => 'TAIF-3', 'title' => null,
            'room' => 'a', 'published' => false, 'members' => [self::M6, self::M7],
            'primary' => self::D1, 'secondary' => self::D2, 'examiners' => null,
            'guidance' => 0, 'missing_reports' => 4, 'inactive' => true,
        ],
        4 => [
            'name' => 'Kelompok 4', 'code' => 'TAIF-4', 'title' => 'Klasifikasi Citra Daun Kopi',
            'room' => 'c', 'published' => true, 'members' => [self::M8, self::M9],
            'primary' => self::D2, 'secondary' => self::D1, 'examiners' => [self::D3, self::D4],
            'guidance' => 8, 'missing_reports' => 0, 'inactive' => false,
        ],
    ];

    /** @return array{name: string, code: string, title: ?string, room: string, published: bool, members: list<int>, primary: int, secondary: int, examiners: ?array{0: int, 1: int}, guidance: int, missing_reports: int, inactive: bool}|null */
    public static function group(int $groupId): ?array
    {
        return self::GROUPS[$groupId] ?? null;
    }

    public static function userName(int $userId): string
    {
        return self::USERS[$userId]['name'] ?? "Pengguna $userId";
    }

    public static function loginOf(int $userId): string
    {
        return self::USERS[$userId]['username'] ?? "user$userId";
    }

    /**
     * Peran pengguna pada kelompok. Pembimbing dan penguji hanya dihitung bila
     * kelompok sudah dipublikasikan (§3.2).
     *
     * @return list<GroupRole>
     */
    public static function rolesIn(int $groupId, int $userId): array
    {
        $g = self::group($groupId);
        if ($g === null) {
            return [];
        }

        $roles = [];
        if (in_array($userId, $g['members'], true)) {
            $roles[] = GroupRole::Member;
        }
        if ($g['published']) {
            if ($userId === $g['primary']) {
                $roles[] = GroupRole::PrimarySupervisor;
            }
            if ($userId === $g['secondary']) {
                $roles[] = GroupRole::SecondarySupervisor;
            }
            if ($g['examiners'] !== null) {
                if ($userId === $g['examiners'][0]) {
                    $roles[] = GroupRole::Examiner1;
                }
                if ($userId === $g['examiners'][1]) {
                    $roles[] = GroupRole::Examiner2;
                }
            }
        }
        if ($userId === self::K1) {
            $roles[] = GroupRole::Coordinator;
        }
        if ($userId === self::B1) {
            $roles[] = GroupRole::Baaf;
        }

        return $roles;
    }

    /**
     * Jendela kegiatan per tahap (berlaku untuk semua kelompok di periode itu),
     * ditambatkan ke awal hari ini (T):
     *  - tahap 1 (Sempro): normal = [T-7 hari, T+7 hari], tanpa tambahan;
     *  - tahap 2 (Sidang TA-II): normal = [T-14, T-7], tambahan = [T-1, T+6].
     * Fase dihitung dari waktu acuan $at, jadi $at = T+10 pada tahap 2 memberi Closed.
     * ContractSampleSeeder menulis tanggal yang sama (relatif terhadap hari seeding).
     *
     * @return array{normalOpen: DateTimeImmutable, normalClose: DateTimeImmutable, extraOpen: ?DateTimeImmutable, extraClose: ?DateTimeImmutable}
     */
    public static function windowDates(int $stageId): array
    {
        $today = new DateTimeImmutable('today');
        $day = static fn (int $n): DateTimeImmutable => $n >= 0
            ? $today->add(new DateInterval("P{$n}D"))
            : $today->sub(new DateInterval('P'.abs($n).'D'));

        if ($stageId === self::STAGE_SIDANG) {
            return [
                'normalOpen' => $day(-14), 'normalClose' => $day(-7),
                'extraOpen' => $day(-1), 'extraClose' => $day(6),
            ];
        }

        return ['normalOpen' => $day(-7), 'normalClose' => $day(7), 'extraOpen' => null, 'extraClose' => null];
    }

    /**
     * Kegiatan timeline per tahap: [activityId, nama, tipe, minggu].
     *
     * @var array<int, list<array{0: int, 1: string, 2: string, 3: int}>>
     */
    public const ACTIVITIES = [
        self::STAGE_SEMPRO => [
            [11, 'Pengajuan Seminar Proposal', 'ta_activity', 8],
            [12, 'Pelaksanaan Seminar Proposal', 'info', 9],
        ],
        self::STAGE_SIDANG => [
            [21, 'Pengajuan Sidang TA-II', 'ta_activity', 15],
            [22, 'Pelaksanaan Sidang TA-II', 'info', 16],
        ],
    ];

    /**
     * Dokumen wajib per tahap: [id, nama, format, maks MB, scope, Turnitin, GenAI].
     *
     * @var array<int, list<array{0: int, 1: string, 2: list<string>, 3: int, 4: string, 5: ?float, 6: ?float}>>
     */
    public const REQUIRED_DOCUMENTS = [
        self::STAGE_SEMPRO => [
            [1, 'Proposal TA', ['pdf'], 10, 'per_group', 30.0, 20.0],
            [2, 'Lembar Bimbingan', ['pdf'], 5, 'per_student', null, null],
        ],
        self::STAGE_SIDANG => [
            [3, 'Buku TA', ['pdf'], 10, 'per_group', 25.0, 20.0],
            [4, 'Lembar Persetujuan Pembimbing', ['pdf'], 5, 'per_group', null, null],
        ],
    ];

    /** Id file contoh: 500 + groupId*10 + requiredDocumentId. */
    public static function documentFileId(int $groupId, int $requiredDocumentId): int
    {
        return 500 + $groupId * 10 + $requiredDocumentId;
    }

    /** Id file bukti similarity: Turnitin = 800 + groupId*10 + docId, GenAI = 900 + …. */
    public static function proofFileId(string $kind, int $groupId, int $requiredDocumentId): int
    {
        return ($kind === 'genai' ? 900 : 800) + $groupId * 10 + $requiredDocumentId;
    }

    /** Pemilik kelompok untuk sebuah file contoh, atau null bila bukan file contoh. */
    public static function groupOfFile(int $fileId): ?int
    {
        foreach ([500, 800, 900] as $base) {
            $groupId = intdiv($fileId - $base, 10);
            $docId = ($fileId - $base) % 10;
            if ($fileId > $base && isset(self::GROUPS[$groupId]) && $docId >= 1 && $docId <= 4) {
                return $groupId;
            }
        }

        return null;
    }
}
