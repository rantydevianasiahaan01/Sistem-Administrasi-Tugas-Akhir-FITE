<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Files;

final readonly class FileRule
{
    /** @param list<string> $extensions huruf kecil, tanpa titik */
    public function __construct(
        public array $extensions,
        public int $maxSizeMb = 10,
    ) {}

    public static function pdfOnly(int $maxSizeMb = 10): self
    {
        return new self(['pdf'], $maxSizeMb);
    }

    /** Dari kolom `required_documents.allowed_formats`, mis. "pdf,docx". */
    public static function fromAllowedFormats(string $allowedFormats, int $maxSizeMb): self
    {
        $extensions = array_values(array_filter(array_map(
            static fn (string $e): string => strtolower(trim($e, " .\t")),
            explode(',', $allowedFormats),
        )));

        return new self($extensions, $maxSizeMb);
    }
}
