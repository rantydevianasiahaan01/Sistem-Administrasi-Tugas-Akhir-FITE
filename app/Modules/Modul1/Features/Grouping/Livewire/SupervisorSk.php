<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grouping\Livewire;

use App\Contracts\Modul1\MasterData\PeriodData;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Modules\Modul1\Features\Grouping\Services\SupervisorSkExport;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Livewire\Component;

/**
 * Halaman /sk-pembimbing (FR-M03-07). Koordinator melihat periode prodinya; BAAF memilih prodi lalu periode.
 * Menampilkan baris yang akan diekspor, kelompok yang dilewati beserta alasannya, tombol unduh .xlsx, dan
 * tautan ke Kelola Pengumuman untuk menerbitkan SK bertanda tangan (PDF) sebagai lampiran.
 */
final class SupervisorSk extends Component
{
    public ?int $studyProgramId = null;

    public ?int $periodId = null;

    public function mount(PeriodReader $periods, SupervisorSkExport $export): void
    {
        $user = Auth::user();
        abort_unless($export->canExport($user), 403);

        $this->studyProgramId = $user->isBaaf()
            ? ($periods->studyPrograms()[0] ?? null)?->id
            : (int) $user->study_program_id;
        $this->periodId = $this->defaultPeriod($periods)?->id;
    }

    public function updatedStudyProgramId(PeriodReader $periods): void
    {
        abort_unless(Auth::user()->isBaaf(), 403); // Koordinator terkunci pada prodinya
        $this->periodId = $this->defaultPeriod($periods)?->id;
    }

    public function render(PeriodReader $periods, SupervisorSkExport $export): View
    {
        $user = Auth::user();
        $preview = ['rows' => [], 'skipped' => [], 'groups' => 0];
        $period = null;
        if ($this->periodId !== null) {
            $period = $export->period($user, $this->periodId); // 403 bila Koordinator memilih periode prodi lain
            $preview = $export->preview($period);
        }

        return view('modul1-grouping::livewire.supervisor-sk', [
            'isBaaf' => $user->isBaaf(),
            'programs' => $user->isBaaf() ? $periods->studyPrograms() : [],
            'periodOptions' => $this->studyProgramId === null ? [] : $periods->forStudyProgram($this->studyProgramId),
            'period' => $period,
            'preview' => $preview,
            'downloadUrl' => $period === null ? null : route('m1.supervisors.sk.download', ['period_id' => $period->id]),
            // Pembuat pengumuman = Koordinator/BAAF aktif (FR-M00-08), sama dengan aktor halaman ini.
            'announcementsUrl' => Route::has('m1.announcements.manage') ? route('m1.announcements.manage') : null,
        ]);
    }

    private function defaultPeriod(PeriodReader $periods): ?PeriodData
    {
        if ($this->studyProgramId === null) {
            return null;
        }

        return $periods->activePeriod($this->studyProgramId) ?? ($periods->forStudyProgram($this->studyProgramId)[0] ?? null);
    }
}
