<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Dashboard\Services;

/**
 * Data CONTOH untuk Beranda per peran (isi sesuai Figma "Beranda · <Peran> · 1440").
 *
 * Sementara dipakai agar tampilan bisa dikerjakan tanpa menunggu backend.
 * Nanti diganti data asli dari service (kelompok, pengumuman, timeline) di Sprint 4 (M00-14).
 *
 * Dipindahkan dari App\Modul1\Support\BerandaDemo (branch feat/layout-modul1, S-9.2).
 */
final class BerandaDemo
{
    public static function for(string $role): array
    {
        return [
            'ringkasan' => self::ringkasan($role),
            'kelompok' => $role === 'mahasiswa' ? self::kelompok() : null,
            'pengumuman' => self::pengumuman(),
            'timeline' => self::timeline(),
            'periode' => 'TA 2026/2027',
            'semester' => 'Semester Ganjil',
            'status_periode' => 'Pendaftaran berlangsung',
        ];
    }

    protected static function ringkasan(string $role): array
    {
        return match ($role) {
            'dosen' => [
                ['judul' => '6 kelompok bimbingan', 'keterangan' => 'Pantau kemajuan dan dokumen mahasiswa bimbingan.', 'route' => 'm1.anak-bimbingan.index'],
                ['judul' => '3 kelompok penguji', 'keterangan' => 'Lihat kelompok yang menjadi tanggung jawab pengujian.', 'route' => 'm1.anak-penguji.index'],
            ],
            'koordinator' => [
                ['judul' => '18 pendaftaran menunggu verifikasi', 'keterangan' => 'Tinjau kelengkapan data dan penetapan kelompok.', 'route' => 'm1.verifikasi.index'],
                ['judul' => '4 kelompok tidak aktif', 'keterangan' => 'Tindak lanjuti kelompok yang belum memperbarui aktivitas.', 'route' => 'm1.monitoring.index'],
            ],
            'baaf' => [
                ['judul' => '12 akun menunggu aktivasi', 'keterangan' => 'Tinjau dan aktifkan akun pengguna yang sudah diverifikasi.', 'route' => 'm1.akun.index'],
                ['judul' => '3 ruangan tersedia', 'keterangan' => 'Kelola ketersediaan ruangan untuk kegiatan tugas akhir.', 'route' => 'm1.ruangan.index'],
            ],
            default => [],
        };
    }

    protected static function kelompok(): array
    {
        return [
            'kode' => 'TAIF-2026/2027-01',
            'judul' => 'Sistem Monitoring Kualitas Air',
            'ruang' => 'Ruang a',
            'anggota' => [
                ['nama' => 'Nadia Siregar', 'nim' => '11322001', 'ketua' => true],
                ['nama' => 'Kevin Situmorang', 'nim' => '11322017', 'ketua' => false],
                ['nama' => 'Clara Simanjuntak', 'nim' => '11322031', 'ketua' => false],
            ],
            'pembimbing_utama' => 'Dr. Rina Siregar, S.T., M.T.',
            'pembimbing_pendamping' => 'Andreas Hutabarat, S.T., M.Eng.',
        ];
    }

    protected static function pengumuman(): array
    {
        return [
            [
                'kategori' => 'Akademik', 'tanggal' => '24 November 2026',
                'judul' => 'Panduan pendaftaran TA 2026/2027',
                'isi' => 'Pendaftaran TA dibuka hingga 30 November 2026. Pastikan data anggota, judul, dan dokumen pendukung sudah lengkap.',
                'lampiran' => ['nama' => 'Panduan_Pendaftaran_TA.pdf', 'ukuran' => 'PDF · 420 KB'],
            ],
            [
                'kategori' => 'Bimbingan', 'tanggal' => '23 November 2026',
                'judul' => 'Ketentuan unggah MoM dan LA',
                'isi' => 'Unggah MoM setiap selesai bimbingan. Gunakan template LA yang berlaku dan pastikan dokumen telah diperiksa pembimbing.',
                'lampiran' => null,
            ],
            [
                'kategori' => 'Administrasi', 'tanggal' => '20 November 2026',
                'judul' => 'Jadwal layanan BAAF selama periode TA',
                'isi' => 'Layanan administrasi TA tersedia Senin–Jumat, pukul 08.00–16.00 WIB. Siapkan kode kelompok saat mengajukan layanan.',
                'lampiran' => ['nama' => 'Jadwal_Layanan_BAAF.pdf', 'ukuran' => 'PDF · 180 KB'],
            ],
        ];
    }

    protected static function timeline(): array
    {
        return [
            ['tahap' => 'Pendaftaran', 'tanggal' => '16–30 Nov 2026', 'aktif' => true],
            ['tahap' => 'Validasi koordinator', 'tanggal' => '1–4 Des 2026', 'aktif' => false],
            ['tahap' => 'Penetapan pembimbing', 'tanggal' => '5–8 Des 2026', 'aktif' => false],
            ['tahap' => 'Bimbingan', 'tanggal' => '9 Des 2026–28 Feb 2027', 'aktif' => false],
        ];
    }
}
