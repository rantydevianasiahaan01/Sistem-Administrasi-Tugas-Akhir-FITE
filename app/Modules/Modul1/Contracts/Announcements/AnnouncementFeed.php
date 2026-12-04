<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Contracts\Announcements;

/**
 * Kontrak internal Modul 1: pengumuman yang tampil di Beranda (Dashboard) untuk satu pengguna.
 * Implementasi: Features\Announcements\Services\DatabaseAnnouncementFeed.
 */
interface AnnouncementFeed
{
    /**
     * Pengumuman tayang (belum lewat Exp. Date) sesuai target prodi pengguna, disematkan di atas.
     *
     * @return list<array{id: int, kategori: string, disematkan: bool, tanggal: string, judul: string, isi: string, lampiran: array{nama: string, ukuran: string}|null}>
     */
    public function latestFor(int $userId, int $limit = 5): array;
}
