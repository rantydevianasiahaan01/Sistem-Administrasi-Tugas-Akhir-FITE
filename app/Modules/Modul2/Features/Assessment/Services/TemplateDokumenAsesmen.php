<?php

namespace App\Modules\Modul2\Features\Assessment\Services;

/**
 * Templat dokumen resmi prodi (Word) untuk Ruang Ujian, satu set per tahap asesmen.
 *
 * Berkas tersimpan di public/templates/modul2/ dengan pola `{nomor}__{jenis}-{KODE}_{TA}-2627.docx`.
 * Templat feedback penguji memuat dua lembar sekaligus: Ketua Penguji dan Anggota Penguji.
 */
final class TemplateDokumenAsesmen
{
    public const DAFTAR_HADIR = '02__DaH';

    public const FEEDBACK_PEMBIMBING = '03__Feedback-Pembimbing';

    public const FEEDBACK_PENGUJI = '04__Feedback-Penguji';

    public const BERITA_ACARA = '05__BA';

    /** Nama tahap (assessment_types.name) → kode tahap pada nama berkas. */
    private const KODE_TAHAP = [
        'Seminar Proposal' => 'SEMPRO_TA1',
        'Sidang TA-I' => 'SIDTA1_TA1',
        'Seminar Hasil' => 'SEMHAS_TA2',
        'Sidang TA-II' => 'SIDTA2_TA2',
    ];

    /** Nama berkas templat; null bila tahap tidak dikenal. */
    public static function namaBerkas(string $jenis, string $namaTahap): ?string
    {
        $kode = self::KODE_TAHAP[$namaTahap] ?? null;

        return $kode === null ? null : "{$jenis}-{$kode}-2627.docx";
    }

    /** URL unduhan templat; null bila tahap tidak dikenal. */
    public static function url(string $jenis, string $namaTahap): ?string
    {
        $nama = self::namaBerkas($jenis, $namaTahap);

        return $nama === null ? null : asset("templates/modul2/{$nama}");
    }
}
