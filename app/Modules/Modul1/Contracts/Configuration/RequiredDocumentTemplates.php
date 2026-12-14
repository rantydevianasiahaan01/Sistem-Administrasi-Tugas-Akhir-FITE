<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Contracts\Configuration;

/**
 * Kontrak internal (13 Des 2026): template berkas per dokumen wajib yang diunggah Koordinator TA, dibaca fitur Documents
 * untuk menampilkan tautan "Template" di tab Dokumen kelompok.
 */
interface RequiredDocumentTemplates
{
    /**
     * @param  list<int>  $requiredDocumentIds
     * @return array<int, int> id dokumen wajib => id berkas template (hanya yang punya template)
     */
    public function forIds(array $requiredDocumentIds): array;
}
