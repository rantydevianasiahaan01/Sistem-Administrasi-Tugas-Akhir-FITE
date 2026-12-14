<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Membatalkan data contoh Modul2FinalGradeDemoSeeder (hanya local/testing): menghapus keputusan contoh sehingga sidang terbuka lagi,
 * dan menghapus nilai administrasi kelompok. Keputusan yang dibuat lewat Ruang Ujian (bukan seeder) tidak disentuh.
 *
 * Jalankan: php artisan db:seed --class=Modul2FinalGradeDemoResetSeeder
 */
class Modul2FinalGradeDemoResetSeeder extends Seeder
{
    public function run(int $groupId = 1): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        DB::transaction(function () use ($groupId): void {
            DB::table('administration_scores')->where('ta_group_id', $groupId)->delete();

            $minutes = DB::table('minutes_submissions as m')
                ->join('assessment_schedules as s', 's.id', '=', 'm.assessment_schedule_id')
                ->join('assessment_submissions as a', 'a.id', '=', 's.assessment_submission_id')
                ->where('a.ta_group_id', $groupId)->where('m.minutes_number', 'like', Modul2FinalGradeDemoSeeder::MINUTES_PREFIX.'%')
                ->get(['m.id', 'm.file_id', 'a.id as submission_id']);

            foreach ($minutes as $row) {
                DB::table('assessment_results')->where('minutes_submission_id', $row->id)->delete();
                DB::table('minutes_confirmations')->where('minutes_submission_id', $row->id)->delete();
                DB::table('minutes_submissions')->where('id', $row->id)->delete();
                DB::table('files')->where('id', $row->file_id)->delete();
                DB::table('assessment_submissions')->where('id', $row->submission_id)->update(['status' => 'scheduled', 'completed_at' => null]);
            }
        });

        $this->command?->info('Data contoh Nilai Akhir dibatalkan: keputusan contoh dan nilai administrasi dihapus.');
    }
}
