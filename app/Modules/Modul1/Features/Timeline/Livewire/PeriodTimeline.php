<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Timeline\Livewire;

use App\Contracts\Modul1\Configuration\StageDirectory;
use App\Contracts\Modul1\MasterData\PeriodData;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Models\User;
use App\Modules\Modul1\Features\Timeline\Models\TimelineActivity;
use App\Modules\Modul1\Features\Timeline\Services\TimelineScope;
use App\Modules\Modul1\Features\Timeline\Services\TimelineService;
use App\Modules\Modul1\Features\Timeline\Services\WeekCalendar;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Timeline Periode (FR-M01-03; Figma M15/D16/K24/B15). Semua peran membaca timeline periode aktif prodinya; BAAF memilih
 * prodi (AC4). Koordinator TA menyunting kegiatan langsung di tabel (tambah, ubah, hapus, simpan sekaligus) dan mengimpor
 * kegiatan (.xlsx).
 */
final class PeriodTimeline extends Component
{
    use WithFileUploads;

    #[Url]
    public string $tipe = '';

    #[Url]
    public ?int $prodi = null;

    /**
     * Tabel timeline yang disunting langsung (12 Des 2026): satu baris per kegiatan, baris baru ber-id null.
     *
     * @var list<array<string, mixed>>
     */
    public array $baris = [];

    /** @var list<array<string, mixed>> */
    public array $barisAsli = [];

    public $berkas = null;

    public string $mode = 'append';

    public string $notice = '';

    /** @var list<array{row:int, reasons:list<string>}> */
    public array $ditolak = [];

    public function mount(): void
    {
        $this->prodi ??= $this->user()->study_program_id;
        $this->muatBaris();
    }

    public function updatedProdi(): void
    {
        $this->muatBaris();
    }

    public function tambahBaris(): void
    {
        $this->authorizeEdit();
        $this->baris[] = ['id' => null, 'name' => '', 'activity_type' => 'ta_activity', 'stage_id' => '',
            'normal_open' => '', 'normal_close' => '', 'extra_open' => '', 'extra_close' => '', 'asli' => []];
    }

    /** Baris baru cukup dibuang; kegiatan tersimpan langsung dihapus. */
    public function hapusBaris(int $i, TimelineService $svc): void
    {
        $this->authorizeEdit();
        $row = $this->baris[$i] ?? null;
        if ($row === null) {
            return;
        }
        if ($row['id'] !== null) {
            $svc->delete($this->activity((int) $row['id']));
            $this->barisAsli = array_values(array_filter($this->barisAsli, fn ($r) => $r['id'] !== $row['id']));
            $this->notice = 'Kegiatan dihapus.';
        }
        unset($this->baris[$i]);
        $this->baris = array_values($this->baris);
        $this->resetErrorBag();
    }

    /**
     * Menyimpan seluruh tabel sekaligus. Minggu ke-N tidak diisi manual: dihitung dari tanggal Normal buka.
     * Tanggal yang tidak diubah mempertahankan jamnya; tanggal baru memakai 00.00 (buka) dan 23.59 (tutup) WIB.
     */
    public function simpanTimeline(TimelineService $svc, WeekCalendar $calendar): void
    {
        $this->authorizeEdit();
        $this->notice = '';
        $this->validate([
            'baris.*.name' => ['required', 'string', 'max:150'],
            'baris.*.activity_type' => ['required', 'in:ta_activity,info'],
            'baris.*.stage_id' => ['nullable', 'integer'],
            'baris.*.normal_open' => ['required', 'date'],
            'baris.*.normal_close' => ['nullable', 'date'],
            'baris.*.extra_open' => ['nullable', 'date'],
            'baris.*.extra_close' => ['nullable', 'date'],
        ], [
            'baris.*.name.required' => 'Nama kegiatan wajib diisi.',
            'baris.*.name.max' => 'Nama kegiatan maksimal 150 karakter.',
            'baris.*.normal_open.required' => 'Tanggal buka wajib diisi.',
        ]);
        $period = $this->period();
        $tz = new DateTimeZone(WeekCalendar::TZ);
        try {
            DB::transaction(function () use ($svc, $calendar, $period, $tz): void {
                foreach ($this->baris as $i => $row) {
                    $minggu = max(0, min(52, $calendar->weekOf($period->startDate, new DateTimeImmutable($row['normal_open'].' 00:00:00', $tz))));
                    $asli = $row['asli'] ?? [];
                    $data = [
                        'name' => $row['name'], 'activity_type' => $row['activity_type'], 'week_number' => $minggu,
                        'stage_id' => $row['stage_id'] === '' || $row['stage_id'] === null ? null : (int) $row['stage_id'],
                        'normal_open_at' => $this->waktu($row['normal_open'], $asli['normal_open'] ?? null, false),
                        'normal_close_at' => $this->waktu($row['normal_close'], $asli['normal_close'] ?? null, true)
                            ?? $calendar->weekEnd($period->startDate, max(1, $minggu))->format('Y-m-d H:i:s'),
                        'extra_open_at' => $this->waktu($row['extra_open'], $asli['extra_open'] ?? null, false),
                        'extra_close_at' => $this->waktu($row['extra_close'], $asli['extra_close'] ?? null, true),
                    ];
                    try {
                        $row['id'] === null ? $svc->create($period, $data) : $svc->update($period, $this->activity((int) $row['id']), $data);
                    } catch (ValidationException $e) {
                        $kolom = ['normal_open_at' => 'normal_open', 'normal_close_at' => 'normal_close', 'extra_open_at' => 'extra_open', 'extra_close_at' => 'extra_close'];
                        foreach ($e->errors() as $k => $m) {
                            $this->addError("baris.$i.".($kolom[$k] ?? $k), $m[0]);
                        }
                        throw $e;
                    }
                }
            });
        } catch (ValidationException) {
            return;
        }
        $this->muatBaris();
        $this->notice = 'Timeline disimpan: '.count($this->baris).' kegiatan.';
    }

    public function impor(TimelineService $svc): void
    {
        $this->authorizeEdit();
        $this->validate(['berkas' => ['required', 'file', 'mimes:xlsx', 'max:5120'], 'mode' => ['in:append,replace']],
            [], ['berkas' => 'file timeline']);
        $r = $svc->import($this->period(), $this->berkas, $this->mode);
        $this->ditolak = $r['rejected'];
        $this->berkas = null;
        $this->muatBaris();
        $this->notice = "{$r['imported']} kegiatan diimpor".($r['rejected'] !== [] ? ', '.count($r['rejected']).' baris ditolak.' : '.');
        if ($r['rejected'] === []) {
            $this->dispatch('tutup-modal', 'impor-timeline');
        }
    }

    public function render(PeriodReader $periods, TimelineService $svc, WeekCalendar $calendar, TimelineScope $scope): View
    {
        $user = $this->user();
        $programs = $user->isBaaf() || $user->study_program_id === null ? $periods->studyPrograms() : [];
        $period = $this->prodi !== null ? $periods->activePeriod($this->prodi) : null;
        if ($this->prodi !== null) {
            abort_unless($scope->canView($user, $this->prodi), 403);
        }
        $data = $period ? $svc->view($period) : ['weeks' => [], 'activities' => []];
        $acts = array_values(array_filter($data['activities'], fn ($a) => $this->tipe === '' || $a['activity_type'] === $this->tipe));
        $stages = [];
        if ($period && app()->bound(StageDirectory::class)) {
            foreach (app(StageDirectory::class)->forPeriod($period->id) as $s) {
                $stages[$s->id] = $s->name;
            }
        }

        return view('modul1-timeline::livewire.period-timeline', [
            'period' => $period, 'activities' => $acts, 'programs' => $programs, 'stages' => $stages,
            'canEdit' => $this->prodi !== null && $scope->canEdit($user, $this->prodi),
            'programName' => $this->prodi !== null ? $periods->studyProgram($this->prodi)->code : null,
            'berubah' => $this->baris != $this->barisAsli,
        ]);
    }

    private function muatBaris(): void
    {
        $this->baris = [];
        $period = $this->prodi !== null ? app(PeriodReader::class)->activePeriod($this->prodi) : null;
        if ($period !== null && app(TimelineScope::class)->canEdit($this->user(), $this->prodi)) {
            $tgl = fn (?string $iso) => $iso !== null ? substr($iso, 0, 10) : '';
            $cal = app(WeekCalendar::class);
            foreach (app(TimelineService::class)->view($period)['activities'] as $a) {
                // Kegiatan lama tanpa tanggal: isi awal dari rentang minggunya.
                $minggu = max(1, (int) $a['week_number']);
                $this->baris[] = [
                    'id' => (int) $a['id'], 'name' => $a['name'], 'activity_type' => $a['activity_type'], 'stage_id' => (string) ($a['stage_id'] ?? ''),
                    'normal_open' => $tgl($a['normal_open_at']) ?: $cal->weekStart($period->startDate, $minggu)->format('Y-m-d'),
                    'normal_close' => $tgl($a['normal_close_at']) ?: ($a['normal_open_at'] === null ? $cal->weekEnd($period->startDate, $minggu)->format('Y-m-d') : ''),
                    'extra_open' => $tgl($a['extra_open_at']), 'extra_close' => $tgl($a['extra_close_at']),
                    'asli' => ['normal_open' => $a['normal_open_at'], 'normal_close' => $a['normal_close_at'], 'extra_open' => $a['extra_open_at'], 'extra_close' => $a['extra_close_at']],
                ];
            }
        }
        $this->barisAsli = $this->baris;
    }

    /** Tanggal (Y-m-d) ke waktu tersimpan; bila tanggal sama dengan aslinya, jam aslinya dipertahankan. */
    private function waktu(?string $tanggal, ?string $asli, bool $tutup): ?string
    {
        if ($tanggal === null || $tanggal === '') {
            return null;
        }
        if ($asli !== null && substr($asli, 0, 10) === $tanggal) {
            return $asli;
        }

        return $tanggal.($tutup ? ' 23:59:59' : ' 00:00:00');
    }

    private function period(): PeriodData
    {
        $p = $this->prodi !== null ? app(PeriodReader::class)->activePeriod($this->prodi) : null;
        abort_if($p === null, 404, 'Belum ada periode aktif.');

        return $p;
    }

    private function activity(int $id): TimelineActivity
    {
        return TimelineActivity::query()->where('academic_period_id', $this->period()->id)->findOrFail($id);
    }

    private function authorizeEdit(): void
    {
        abort_unless($this->prodi !== null && app(TimelineScope::class)->canEdit($this->user(), $this->prodi), 403);
    }

    private function user(): User
    {
        /** @var User $u */
        $u = Auth::user();

        return $u;
    }
}
