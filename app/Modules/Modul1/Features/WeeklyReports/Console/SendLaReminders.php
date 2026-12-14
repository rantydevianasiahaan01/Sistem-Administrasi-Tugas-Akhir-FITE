<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\WeeklyReports\Console;

use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Modules\Modul1\Features\WeeklyReports\Models\WeeklyReport;
use App\Modules\Modul1\Features\WeeklyReports\Services\WeeklyReportService;
use App\Shared\Support\TanggalWib;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Pengingat LA otomatis (FR-M04-15 AC1, Route API §8.4): setiap jam, kelompok tahap c yang belum mengunggah LA minggu
 * berjalan dan tenggatnya ≤ 24 jam lagi menerima satu notifikasi (dedupe per kelompok per minggu).
 */
final class SendLaReminders extends Command
{
    protected $signature = 'la:send-reminders';

    protected $description = 'Kirim pengingat LA mingguan H-1 ke kelompok yang belum mengunggah';

    public function handle(GroupAccessGate $gate, WeeklyReportService $reports, NotificationService $notifications): int
    {
        $now = CarbonImmutable::now('Asia/Jakarta');
        $sent = 0;
        $ids = DB::table('ta_groups')->where('is_published', true)->pluck('id');
        foreach ($ids as $id) {
            $g = $gate->summary((int) $id);
            $week = $reports->currentWeek($g);
            $deadline = $reports->deadline($g, $week);
            if ($now->greaterThan($deadline) || $now->diffInHours($deadline) > 24) {
                continue;
            }
            $done = WeeklyReport::query()->where('ta_group_id', $g->id)->where('week_number', $week)->whereIn('status', ['pending', 'pending_coordinator', 'approved'])->exists();
            if ($done) {
                continue;
            }
            $notifications->notifyGroup($g->id, [GroupRole::Member], new NotificationData(
                type: 'la_reminder', title: 'Pengingat '.$reports->label($g, $week), body: 'Tenggat '.TanggalWib::singkat($deadline).'. Unggah Form LA terisi.',
                routeName: 'm1.groups.weekly-reports', routeParams: ['group' => $g->id], groupId: $g->id, dedupeKey: "la-reminder:{$g->id}:$week",
            ));
            $sent++;
        }
        $this->info("Pengingat LA dikirim ke $sent kelompok.");

        return self::SUCCESS;
    }
}
