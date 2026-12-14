<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Progress\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * F12.6: statistik agregat lintas prodi dan lintas periode untuk Koordinator TA (Figma K16).
 * Hanya angka agregat; tidak ada data pribadi prodi lain.
 */
final class StatisticsService
{
    /** @return list<string> nama periode unik, terbaru dulu */
    public function periodNames(): array
    {
        return DB::table('academic_periods')->distinct()->orderByDesc('name')->pluck('name')->map(fn ($n) => (string) $n)->all();
    }

    /** @return array<int, string> id prodi → kode */
    public function programs(): array
    {
        return DB::table('study_programs')->where('is_active', true)->orderBy('code')->pluck('code', 'id')->map(fn ($c) => (string) $c)->all();
    }

    /**
     * Per prodi pada satu periode: jumlah kelompok, yang terjadwal/selesai, lulus, dan perlu perhatian.
     *
     * @return list<array{code: string, total: int, progressed: int, graduated: int, attention: int}>
     */
    public function crossProgram(string $periodName, ?CarbonImmutable $today = null): array
    {
        $today ??= CarbonImmutable::now('Asia/Jakarta');
        $out = [];

        foreach ($this->programs() as $programId => $code) {
            $ids = DB::table('ta_groups as g')->join('academic_periods as p', 'p.id', '=', 'g.academic_period_id')
                ->where('g.study_program_id', $programId)->where('p.name', $periodName)->whereNotNull('g.official_code')
                ->pluck('g.id')->all();

            $graduated = $this->graduatedIds($ids);
            $progressed = DB::table('assessment_submissions')->whereIn('ta_group_id', $ids)->whereIn('status', ['scheduled', 'completed'])
                ->distinct()->pluck('ta_group_id')->merge($graduated)->unique()->count();

            $overdue = DB::table('revisions')->whereIn('ta_group_id', $ids)->where('status', 'in_progress')
                ->where('due_date', '<', $today->toDateString())->distinct()->pluck('ta_group_id');
            $withoutSupervisor = collect($ids)->diff(
                DB::table('group_lecturers')->whereIn('ta_group_id', $ids)->where('role', 'supervisor_1')->where('is_active', true)->pluck('ta_group_id')
            )->diff($graduated);

            $out[] = [
                'code' => $code,
                'total' => count($ids),
                'progressed' => $progressed,
                'graduated' => count($graduated),
                'attention' => $overdue->merge($withoutSupervisor)->unique()->count(),
            ];
        }

        return $out;
    }

    /**
     * Per periode untuk satu prodi: jumlah kelompok dan yang lulus tepat waktu (SKL terbit paling lambat akhir periode).
     *
     * @return list<array{period: string, total: int, onTime: int, percent: ?int, running: bool}>
     */
    public function crossPeriod(int $programId, ?CarbonImmutable $today = null): array
    {
        $today ??= CarbonImmutable::now('Asia/Jakarta');

        return DB::table('academic_periods')->where('study_program_id', $programId)->orderBy('start_date')
            ->get(['id', 'name', 'end_date', 'status'])
            ->groupBy('name')
            ->map(function ($periods, $name) use ($programId, $today): array {
                $ids = DB::table('ta_groups')->where('study_program_id', $programId)->whereIn('academic_period_id', $periods->pluck('id'))
                    ->whereNotNull('official_code')->pluck('id')->all();
                $end = (string) $periods->max('end_date');
                $running = $periods->contains(fn ($p) => $p->status === 'active') || $today->toDateString() <= $end;
                $onTime = $ids === [] ? 0 : DB::table('graduation_letters')->whereIn('ta_group_id', $ids)->where('type', 'skl')
                    ->where('issued_on', '<=', $end)->distinct()->count('ta_group_id');

                return [
                    'period' => (string) $name,
                    'total' => count($ids),
                    'onTime' => $onTime,
                    'percent' => $running || $ids === [] ? null : (int) round($onTime / count($ids) * 100),
                    'running' => $running,
                ];
            })->values()->all();
    }

    /**
     * @param  list<int>  $ids
     * @return list<int>
     */
    private function graduatedIds(array $ids): array
    {
        return $ids === [] ? [] : DB::table('graduation_letters')->whereIn('ta_group_id', $ids)->where('type', 'skl')
            ->distinct()->pluck('ta_group_id')->map(fn ($id) => (int) $id)->all();
    }
}
