<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Graduation\Data;

/**
 * Satu berkas/tautan artefak akhir yang diperiksa Pembimbing 1 (F11.2), mis. "Laporan TA final" dengan
 * subteks "Laporan_TA_TAIF-1_final.pdf · PDF · maks 10 MB". Kunci berupa string ("a{id}") agar aman dipakai
 * sebagai kunci larik Livewire.
 */
final readonly class ArtifactReviewFile
{
    public function __construct(
        public string $key,
        public int $artifactId,
        public string $label,
        public string $content,
        public string $spec,
        public ?int $fileId,
        public ?string $linkUrl,
    ) {}

    public static function keyFor(int $artifactId): string
    {
        return 'a'.$artifactId;
    }

    /** Subteks baris: nama berkas atau tautan, lalu spesifikasi checklist. */
    public function detail(): string
    {
        return $this->content !== '' ? "{$this->content} · {$this->spec}" : $this->spec;
    }
}
