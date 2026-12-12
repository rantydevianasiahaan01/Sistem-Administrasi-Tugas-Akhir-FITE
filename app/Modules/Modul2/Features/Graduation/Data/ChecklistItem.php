<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Graduation\Data;

/**
 * Satu butir checklist artefak akhir dari konfigurasi prodi (required_documents pada tahap "Artefak Akhir").
 *
 * Keterangan tambahan ditulis Koordinator di nama butir setelah " · ", mis. "Poster TA · A1" → nama "Poster TA",
 * keterangan "A1". Tanpa keterangan, spesifikasi memakai batas ukuran konfigurasi (mis. "PDF · maks 10 MB").
 */
final readonly class ChecklistItem
{
    /** Format allowed_formats yang menandai butir berupa tautan, bukan berkas. */
    public const LINK_FORMATS = ['url', 'link', 'tautan'];

    /**
     * @param  list<string>  $formats  huruf kecil tanpa titik, mis. ['pdf']
     */
    public function __construct(
        public int $id,
        public string $name,
        public ?string $note,
        public array $formats,
        public int $maxSizeMb,
        public string $scope,
        public bool $isRequired,
    ) {}

    public static function fromRow(object $row): self
    {
        $parts = explode(' · ', (string) $row->name, 2);
        $formats = array_values(array_filter(array_map(
            static fn (string $f): string => strtolower(trim($f, " .\t")),
            explode(',', (string) $row->allowed_formats),
        )));

        return new self(
            id: (int) $row->id,
            name: trim($parts[0]),
            note: isset($parts[1]) && trim($parts[1]) !== '' ? trim($parts[1]) : null,
            formats: $formats,
            maxSizeMb: (int) $row->max_size_mb,
            scope: (string) $row->scope,
            isRequired: (bool) $row->is_required,
        );
    }

    public function isLink(): bool
    {
        return array_intersect($this->formats, self::LINK_FORMATS) !== [];
    }

    /** Ekstensi berkas yang diterima (tanpa penanda tautan). */
    public function fileFormats(): array
    {
        return array_values(array_diff($this->formats, self::LINK_FORMATS));
    }

    /** Baris kedua kolom Artefak, mis. "PDF · maks 10 MB" atau "Tautan · maks 5 menit". */
    public function spec(): string
    {
        $type = $this->isLink() ? 'Tautan' : implode('/', array_map('strtoupper', $this->fileFormats()));
        $detail = $this->note ?? ($this->isLink() ? null : "maks {$this->maxSizeMb} MB");

        return $detail === null ? $type : "$type · $detail";
    }

    /** Atribut accept input berkas, mis. ".pdf,.zip". */
    public function accept(): string
    {
        return implode(',', array_map(static fn (string $f): string => ".$f", $this->fileFormats()));
    }
}
