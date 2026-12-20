<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Workspace\Data;

/**
 * Tahap ruang kelompok (ta_groups.room_stage, FR-M03-11; architect.md glosarium "terbuka bertahap a–b–c").
 *  a — kelompok dibentuk; anggota mengajukan judul.
 *  b — judul disetujui Koordinator; menunggu publikasi pembimbing (GroupTitleWriter).
 *  c — pembimbing dipublikasikan; fitur bimbingan, LA, dokumen terbuka (SupervisorService::publish).
 */
enum RoomStage: string
{
    case A = 'a';
    case B = 'b';
    case C = 'c';

    public function rank(): int
    {
        return match ($this) {
            self::A => 1,
            self::B => 2,
            self::C => 3,
        };
    }

    public function reached(self $required): bool
    {
        return $this->rank() >= $required->rank();
    }

    public function label(): string
    {
        return match ($this) {
            self::A => 'Kelompok dibentuk',
            self::B => 'Judul disetujui',
            self::C => 'Pembimbing aktif',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::A => 'Ajukan usulan judul. Fitur bimbingan terbuka setelah judul disetujui dan pembimbing dipublikasikan.',
            self::B => 'Judul sudah disetujui. Menunggu Koordinator memublikasikan pembimbing.',
            self::C => 'Pembimbing sudah dipublikasikan. Bimbingan, laporan kegiatan, dan dokumen dapat dikerjakan.',
        };
    }

    /**
     * Alasan fitur terkunci, dilihat dari tahap kelompok SEKARANG: langkah berikutnya yang
     * harus terjadi (di tahap a: judul belum disetujui; di tahap b: pembimbing belum dipublikasikan).
     *
     * @return array{code: string, message: string}
     */
    public function lockedReason(): array
    {
        return match ($this) {
            self::A => ['code' => 'title_not_approved', 'message' => 'Terbuka setelah pembimbing dipublikasikan Koordinator.'], // DEF-M03-003: pesan AC sama dengan tahap B
            self::B, self::C => ['code' => 'supervisors_not_published', 'message' => 'Terbuka setelah pembimbing dipublikasikan Koordinator.'],
        };
    }
}
