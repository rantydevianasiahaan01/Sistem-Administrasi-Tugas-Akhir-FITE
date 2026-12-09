<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Graduation\Data;

use DateTimeImmutable;

/**
 * Satu baris tabel STMS/SKL per mahasiswa pada halaman Penerbitan Surat BAAF.
 *
 * - none : belum ada berkas ("Belum diunggah", aksi Unggah berkas)
 * - draft: berkas final sudah diunggah BAAF tetapi belum dikirim ("Siap dikirim", aksi Kirim/Ganti)
 * - sent : surat terbit dan terkirim ke mahasiswa ("Terkirim", aksi Lihat); baris graduation_letters ada
 */
final readonly class LetterRow
{
    public const NONE = 'none';

    public const DRAFT = 'draft';

    public const SENT = 'sent';

    public function __construct(
        public int $studentId,
        public string $name,
        public string $nim,
        public string $type,
        public string $state,
        public ?string $number = null,
        public ?int $fileId = null,
        public ?string $fileName = null,
        public ?int $sizeBytes = null,
        public ?DateTimeImmutable $at = null,
    ) {}

    public function key(): string
    {
        return $this->type.'-'.$this->studentId;
    }

    public function statusLabel(): string
    {
        return match ($this->state) {
            self::SENT => 'Terkirim',
            self::DRAFT => 'Siap dikirim',
            default => 'Belum diunggah',
        };
    }

    /** "214 KB" */
    public function sizeLabel(): string
    {
        $bytes = (int) $this->sizeBytes;

        return $bytes >= 1024 * 1024
            ? str_replace('.', ',', (string) round($bytes / 1024 / 1024, 1)).' MB'
            : max(1, (int) round($bytes / 1024)).' KB';
    }
}
