<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Contracts\Grouping;

/**
 * Kontrak internal (disediakan Grouping, dipakai Titles). Satu-satunya jalan Titles
 * menulis ta_groups.current_title (R2: tabel ta_groups milik Grouping).
 * Ruang kelompok naik ke tahap (b) saat judul pertama disetujui (M03-11).
 */
interface GroupTitleWriter
{
    public function setTitle(int $groupId, string $title): void;
}
