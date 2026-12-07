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
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Timeline Periode (FR-M01-03; Figma M15/D16/K24/B15). Semua peran membaca timeline periode aktif prodinya; BAAF memilih
 * prodi (AC4). Koordinator TA menambah, mengubah, menghapus, dan mengimpor kegiatan (.xlsx).
 */
final class PeriodTimeline extends Component
{
    use WithFileUploads;

    #[Url]
    public string $tipe = '';

    #[Url]
    public ?int $prodi = null;

    public ?int $editId = null;

    /** @var array<string, mixed> */
    public array $form = [];

    public $berkas = null;

    public string $mode = 'append';

    public string $notice = '';

    /** @var list<array{row:int, reasons:list<string>}> */
    public array $ditolak = [];

    public function mount(): void
    {
        $this->prodi ??= $this->user()->study_program_id;
        $this->kosongkan();
    }

    public function tambah(): void
    {
        $this->authorizeEdit();
        $this->editId = null;
        $this->kosongkan();
        $this->resetErrorBag();
        $this->dispatch('buka-modal', 'kegiatan');
    }

    public function ubah(int $id): void
    {
        $this->authorizeEdit();
        $a = $this->activity($id);
        $f = fn ($d) => $d?->setTimezone(WeekCalendar::TZ)->format('Y-m-d\TH:i') ?? '';
        $this->editId = $a->id;
        $this->form = ['name' => $a->name, 'activity_type' => $a->activity_type, 'week_number' => (string) $a->week_number,
            'stage_id' => (string) ($a->stage_id ?? ''), 'normal_open_at' => $f($a->normal_open_at), 'normal_close_at' => $f($a->normal_close_at),
            'extra_open_at' => $f($a->extra_open_at), 'extra_close_at' => $f($a->extra_close_at)];
        $this->resetErrorBag();
        $this->dispatch('buka-modal', 'kegiatan');
    }

    public function simpan(TimelineService $svc): void
    {
        $this->authorizeEdit();
        $this->validate([
            'form.name' => ['required', 'string', 'max:150'], 'form.activity_type' => ['required', 'in:ta_activity,info'],
            'form.week_number' => ['required', 'integer', 'min:0', 'max:52'],
        ], [], ['form.name' => 'nama kegiatan', 'form.week_number' => 'minggu', 'form.activity_type' => 'tipe']);
        $data = array_map(fn ($v) => $v === '' ? null : $v, $this->form);
        $data['week_number'] = (int) $data['week_number'];
        $data['stage_id'] = $data['stage_id'] !== null ? (int) $data['stage_id'] : null;
        try {
            $period = $this->period();
            $this->editId === null ? $svc->create($period, $data) : $svc->update($period, $this->activity($this->editId), $data);
        } catch (ValidationException $e) {
            foreach ($e->errors() as $k => $m) {
                $this->addError('form.'.$k, $m[0]);
            }

            return;
        }
        $this->notice = $this->editId === null ? 'Kegiatan ditambahkan.' : 'Kegiatan diperbarui.';
        $this->dispatch('tutup-modal', 'kegiatan');
    }

    public function hapus(int $id, TimelineService $svc): void
    {
        $this->authorizeEdit();
        $svc->delete($this->activity($id));
        $this->notice = 'Kegiatan dihapus.';
    }

    public function impor(TimelineService $svc): void
    {
        $this->authorizeEdit();
        $this->validate(['berkas' => ['required', 'file', 'mimes:xlsx', 'max:5120'], 'mode' => ['in:append,replace']],
            [], ['berkas' => 'file timeline']);
        $r = $svc->import($this->period(), $this->berkas, $this->mode);
        $this->ditolak = $r['rejected'];
        $this->berkas = null;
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
        $weeks = collect($data['weeks'])->keyBy('week');
        $current = $period ? $calendar->weekOf($period->startDate, new DateTimeImmutable('now', new DateTimeZone(WeekCalendar::TZ))) : null;
        $stages = [];
        if ($period && app()->bound(StageDirectory::class)) {
            foreach (app(StageDirectory::class)->forPeriod($period->id) as $s) {
                $stages[$s->id] = $s->name;
            }
        }

        return view('modul1-timeline::livewire.period-timeline', [
            'period' => $period, 'activities' => $acts, 'weeks' => $weeks, 'current' => $current, 'programs' => $programs,
            'canEdit' => $this->prodi !== null && $scope->canEdit($user, $this->prodi), 'stages' => $stages,
            'programName' => $this->prodi !== null ? $periods->studyProgram($this->prodi)->code : null,
        ]);
    }

    private function kosongkan(): void
    {
        $this->form = ['name' => '', 'activity_type' => 'ta_activity', 'week_number' => '', 'stage_id' => '',
            'normal_open_at' => '', 'normal_close_at' => '', 'extra_open_at' => '', 'extra_close_at' => ''];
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
