<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Graduation\Data;

/**
 * Status satu butir artefak akhir yang tampil ke mahasiswa (F11.1, Figma M11 Artefak Akhir).
 *
 * Skema final_artifacts.status hanya mengenal uploaded/approved/returned, jadi tahap kirim dan verifikasi BAAF
 * dibaca dari entri terakhir decision_history (lihat FinalArtifact::presentStatus()).
 */
enum ArtifactStatus: string
{
    case NotUploaded = 'not_uploaded';
    case Uploaded = 'uploaded';
    case SupervisorReview = 'supervisor_review';
    case AwaitingBaaf = 'awaiting_baaf';
    case AcceptedByBaaf = 'accepted_by_baaf';
    case NeedsFix = 'needs_fix';

    public function label(): string
    {
        return match ($this) {
            self::NotUploaded => 'Belum diunggah',
            self::Uploaded => 'Diunggah',
            self::SupervisorReview => 'Diperiksa pembimbing',
            self::AwaitingBaaf => 'Menunggu verifikasi BAAF',
            self::AcceptedByBaaf => 'Diterima BAAF',
            self::NeedsFix => 'Perlu perbaikan',
        };
    }

    /** Kelas warna pil status (Figma: abu lembut, kuning, biru, hijau, merah). */
    public function pillClass(): string
    {
        return match ($this) {
            self::NotUploaded, self::Uploaded => 'bg-[#F1F5F9] text-[#1E2939]',
            self::SupervisorReview => 'bg-[#FFFBEB] text-[#973C00]',
            self::AwaitingBaaf => 'bg-[#EFF6FF] text-[#1C398E]',
            self::AcceptedByBaaf => 'bg-[#F0FDF4] text-[#016630]',
            self::NeedsFix => 'bg-[#FEF2F2] text-[#9F0712]',
        };
    }

    /** Mahasiswa masih boleh mengunggah atau mengganti butir ini. */
    public function editable(): bool
    {
        return in_array($this, [self::NotUploaded, self::Uploaded, self::NeedsFix], true);
    }

    /** Sudah ada berkas atau tautan. */
    public function hasContent(): bool
    {
        return $this !== self::NotUploaded;
    }
}
