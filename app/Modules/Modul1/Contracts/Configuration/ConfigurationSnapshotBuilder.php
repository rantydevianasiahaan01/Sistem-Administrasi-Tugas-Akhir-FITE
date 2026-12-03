<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Contracts\Configuration;

use App\Contracts\Modul1\Common\RuleViolationException;

/**
 * Kontrak internal (disediakan Configuration). Dipakai Grouping saat membentuk kelompok:
 * version disalin ke ta_groups.config_version, snapshot ke ta_groups.config_snapshot (BR-36).
 */
interface ConfigurationSnapshotBuilder
{
    /** @throws RuleViolationException konfigurasi prodi-periode belum diisi */
    public function current(int $studyProgramId, int $periodId): SnapshotPayload;
}
