<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Contracts\Timeline;

use Illuminate\Validation\ValidationException;

/**
 * Kontrak internal (disediakan Timeline). Dipakai Configuration agar kartu Tahapan TA
 * dapat membaca dan mengatur jadwal tahap; jadwal ini sama dengan kegiatan utama tahap
 * di Timeline Kegiatan dan Timeline Beranda.
 */
interface StageSchedule
{
    /**
     * Jendela Normal dan Tambahan kegiatan utama tiap tahap (tanggal WIB, Y-m-d).
     *
     * @param  list<int>  $stageIds
     * @return array<int, array{open: ?string, close: ?string, extra_open: ?string, extra_close: ?string}>
     */
    public function windows(int $periodId, array $stageIds): array;

    /**
     * Membuat atau memperbarui kegiatan utama tahap. Buka dan tutup kosong menghapus kegiatan utamanya.
     * Jendela Tambahan opsional: keduanya diisi atau keduanya kosong, dan dimulai setelah jendela Normal ditutup.
     *
     * @throws ValidationException kunci `open` / `close` / `extra_open` / `extra_close`
     */
    public function schedule(int $periodId, int $stageId, string $name, ?string $open, ?string $close, ?string $extraOpen, ?string $extraClose): void;

    /** Menghapus semua kegiatan timeline milik tahap (sebelum tahap dihapus). */
    public function forgetStage(int $stageId): void;
}
