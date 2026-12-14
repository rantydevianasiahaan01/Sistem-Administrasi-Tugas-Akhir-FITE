<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Contracts\Grouping;

/**
 * Kontrak internal (disediakan fitur Grouping, pemilik ta_groups).
 * Dipakai Configuration (ConfigurationReader) dan Timeline (TimelineWindowService)
 * untuk mengetahui periode kelompok dan snapshot konfigurasinya tanpa membaca tabel ta_groups.
 * Arah dependensi dibalik lewat antarmuka (DIP), jadi Configuration/Timeline tidak memakai kode Grouping.
 */
interface GroupConfigSource
{
    public function periodOf(int $groupId): ?GroupPeriodRef;

    /** @return array<string,mixed>|null isi ta_groups.config_snapshot; null bila kelompok tidak ada */
    public function configSnapshotOf(int $groupId): ?array;

    /** Apakah periode ini sudah punya kelompok (snapshot sudah merujuk tahapnya). */
    public function periodHasGroups(int $periodId): bool;

    /** Apakah ada kelompok periode ini yang snapshot konfigurasinya memuat tahap tersebut. */
    public function stageInSnapshots(int $periodId, int $stageId): bool;
}
