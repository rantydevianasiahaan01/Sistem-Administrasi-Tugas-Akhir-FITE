<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Progress\Http\Controllers;

use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul2\Features\Progress\Services\BaafDashboardService;
use App\Modules\Modul2\Features\Progress\Services\StudentDashboardService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Halaman /ringkasan-asesmen (route m2.overview).
 *
 * - BAAF: Dashboard BAAF asli (Figma "PERUBAHAN · HTML v6" B04).
 * - Mahasiswa: Dashboard Mahasiswa dengan status kelayakan yang sama dengan halaman Pengajuan Seminar/Sidang.
 * - Dosen, Koordinator: tetap memakai tampilan prototipe Modul 1 per peran sampai halaman aslinya dibuat.
 *
 * Simulasi (hanya local/testing): ?simulasi=contoh (3 jadwal terbit seperti Figma) atau ?simulasi=kosong (empty state).
 */
final class AssessmentOverviewController
{
    /** Peta peran → tampilan prototipe Modul 1 (sama dengan pendaftaran prototipe m2.overview sebelumnya). */
    private const PROTOTYPE_VIEWS = [
        'dosen' => 'm2-dsn-dash',
        'koordinator' => 'm2-koor-ringkasan',
    ];

    public function __invoke(Request $request, BaafDashboardService $dashboard, StudentDashboardService $student): View
    {
        /** @var User $user */
        $user = $request->user();

        $type = $user->account_type;
        if (is_string($type)) {
            $type = AccountType::tryFrom($type);
        }

        if ($type === AccountType::Student) {
            return view('modul2-progress::pages.student-dashboard', $student->forUser($user));
        }

        if ($type !== AccountType::Baaf) {
            return view('modul1-prototypes::pages.m2-per-peran', ['peta' => self::PROTOTYPE_VIEWS]);
        }

        $simulasi = app()->environment(['local', 'testing'])
            ? strtolower(trim((string) $request->query('simulasi', '')))
            : '';

        if ($simulasi === 'contoh') {
            $sample = $dashboard->sample();

            return $this->page($sample['kpis'], $sample['schedules'], $sample['today'], simulated: true);
        }

        if ($simulasi === 'kosong') {
            return $this->page(
                ['readyToSchedule' => 0, 'artifactsPending' => 0, 'lettersReady' => 0],
                [],
                CarbonImmutable::create(2027, 1, 4, 8, 0, 0, 'Asia/Jakarta'),
                simulated: true,
            );
        }

        return $this->page($dashboard->kpis(), $dashboard->publishedSchedules(), CarbonImmutable::now('Asia/Jakarta'), simulated: false);
    }

    /**
     * @param  array{readyToSchedule: int, artifactsPending: int, lettersReady: int}  $kpis
     * @param  list<array{waktu: string, kegiatan: string}>  $schedules
     */
    private function page(array $kpis, array $schedules, CarbonImmutable $today, bool $simulated): View
    {
        return view('modul2-progress::pages.baaf-dashboard', [
            'kpis' => $kpis,
            'schedules' => $schedules,
            'todayLabel' => $today->locale('id')->translatedFormat('l, j F Y'),
            'simulated' => $simulated,
        ]);
    }
}
