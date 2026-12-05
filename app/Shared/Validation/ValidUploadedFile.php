<?php

declare(strict_types=1);

namespace App\Shared\Validation;

use App\Contracts\Modul1\Files\FileRule;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * Validasi unggahan (FR-M05-05; Route API §8 "Validasi file"): ekstensi diizinkan, MIME ASLI
 * (dibaca dari isi berkas, bukan dari klien) cocok dengan ekstensinya, dan ukuran maksimal.
 * Dipakai FileStorageService::validate dan boleh dipakai FormRequest fitur mana pun:
 *   'file' => ['required', 'file', new ValidUploadedFile(FileRule::pdfOnly())]
 */
final class ValidUploadedFile implements ValidationRule
{
    /** Ekstensi → MIME asli yang diterima (deteksi fileinfo). */
    public const MIME_MAP = [
        'pdf' => ['application/pdf'],
        'doc' => ['application/msword', 'application/vnd.ms-office', 'application/octet-stream'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
        'xls' => ['application/vnd.ms-excel', 'application/vnd.ms-office', 'application/octet-stream'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
        'ppt' => ['application/vnd.ms-powerpoint', 'application/vnd.ms-office', 'application/octet-stream'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip'],
        'png' => ['image/png'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'zip' => ['application/zip', 'application/x-zip-compressed'],
        'csv' => ['text/csv', 'text/plain', 'application/csv'],
        'txt' => ['text/plain'],
    ];

    public function __construct(private readonly FileRule $rule) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            $fail('Berkas gagal diunggah. Coba lagi.');

            return;
        }

        $extension = strtolower($value->getClientOriginalExtension());
        if (! in_array($extension, $this->rule->extensions, true)) {
            $fail('Format file harus: '.implode(', ', $this->rule->extensions).'.');

            return;
        }

        $realMime = (string) $value->getMimeType(); // fileinfo dari isi berkas
        $accepted = self::MIME_MAP[$extension] ?? null;
        if ($accepted !== null && ! in_array($realMime, $accepted, true)) {
            $fail("Isi file tidak sesuai format .$extension.");

            return;
        }

        if ($value->getSize() > $this->rule->maxSizeMb * 1024 * 1024) {
            $fail("Ukuran file maksimal {$this->rule->maxSizeMb} MB.");
        }
    }
}
