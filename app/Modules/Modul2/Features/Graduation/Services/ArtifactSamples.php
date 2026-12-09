<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Graduation\Services;

use App\Modules\Modul2\Features\Graduation\Data\ChecklistItem;
use Illuminate\Http\UploadedFile;
use ZipArchive;

/**
 * Contoh isi artefak untuk demo lokal ("Isi semua contoh (demo)", tautan "Contoh", dan ?simulasi=).
 * Hanya dipakai di lingkungan local/testing; checklist contoh dipakai simulasi bila prodi belum mengonfigurasinya.
 */
final class ArtifactSamples
{
    /** Checklist contoh S1IF (Figma M11) dalam bentuk baris required_documents: [nama, format, maks MB, contoh berkas]. */
    private const DEMO_CHECKLIST = [
        ['Laporan TA final', 'pdf', 10, 'Laporan_TA_{code}_final.pdf'],
        ['Artikel ilmiah · format jurnal prodi', 'pdf', 10, 'Artikel_{code}_final.pdf'],
        ['Kode sumber & panduan instalasi', 'zip', 10, 'Source_{code}.zip'],
        ['Poster TA · A1', 'pdf', 10, 'Poster_{code}.pdf'],
        ['Video demo sistem · maks 5 menit', 'url', 10, 'https://youtu.be/sita-{slug}-demo'],
        ['Abstrak Bahasa Indonesia & Inggris · 1 halaman', 'pdf', 10, 'Abstrak_{code}.pdf'],
    ];

    public static function allowed(): bool
    {
        return app()->environment('local', 'testing');
    }

    /** @return list<ChecklistItem> */
    public static function demoChecklist(): array
    {
        return array_map(static fn (array $row, int $i): ChecklistItem => ChecklistItem::fromRow((object) [
            'id' => $i + 1, 'name' => $row[0], 'allowed_formats' => $row[1], 'max_size_mb' => $row[2], 'scope' => 'per_group', 'is_required' => true,
        ]), self::DEMO_CHECKLIST, array_keys(self::DEMO_CHECKLIST));
    }

    /** Nama berkas atau tautan contoh untuk satu butir, mis. "Poster_TAIF-1.pdf". */
    public static function content(ChecklistItem $item, string $groupCode): string
    {
        $code = $groupCode !== '' ? $groupCode : 'TA';
        $template = null;

        foreach (self::DEMO_CHECKLIST as [$name, , , $sample]) {
            if (mb_strtolower(explode(' · ', $name)[0]) === mb_strtolower($item->name)) {
                $template = $sample;
            }
        }

        $template ??= $item->isLink()
            ? 'https://youtu.be/sita-{slug}-'.str($item->name)->slug()
            : str($item->name)->ascii()->replaceMatches('/[^A-Za-z0-9]+/', '_')->trim('_').'_{code}.'.($item->fileFormats()[0] ?? 'pdf');

        return strtr($template, ['{code}' => $code, '{slug}' => strtolower(str_replace('-', '', $code))]);
    }

    /** Berkas contoh yang lolos validasi isi (PDF atau ZIP kecil). */
    public static function file(string $name): UploadedFile
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'art');
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        if ($extension === 'zip' && class_exists(ZipArchive::class)) {
            $zip = new ZipArchive;
            $zip->open($path, ZipArchive::OVERWRITE);
            $zip->addFromString('README.md', "# Panduan instalasi\n");
            $zip->close();
        } elseif ($extension === 'zip') {
            file_put_contents($path, "PK\x05\x06".str_repeat("\0", 18));
        } else {
            file_put_contents($path, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n".$name);
        }

        $mime = $extension === 'zip' ? 'application/zip' : 'application/pdf';

        return new UploadedFile($path, $name, $mime, null, true);
    }
}
