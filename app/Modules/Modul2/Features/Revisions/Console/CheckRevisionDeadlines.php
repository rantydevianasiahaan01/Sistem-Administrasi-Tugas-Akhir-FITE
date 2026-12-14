<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Revisions\Console;

use App\Modules\Modul2\Features\Revisions\Services\RevisionDeadlineRunner;
use Illuminate\Console\Command;

/** F09.4: kirim pengingat tenggat revisi ke mahasiswa dan eskalasi keterlambatan ke Ketua Sidang. Dijadwalkan harian. */
final class CheckRevisionDeadlines extends Command
{
    protected $signature = 'm2:revisions-check-deadlines';

    protected $description = 'Kirim pengingat tenggat revisi dan eskalasi revisi yang terlambat (F09.4)';

    public function handle(RevisionDeadlineRunner $runner): int
    {
        $s = $runner->run();

        $this->info("Revisi diperiksa: {$s['checked']} · pengingat: {$s['reminders']} · eskalasi: {$s['escalations']} · gagal: {$s['failures']}");

        return $s['failures'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
