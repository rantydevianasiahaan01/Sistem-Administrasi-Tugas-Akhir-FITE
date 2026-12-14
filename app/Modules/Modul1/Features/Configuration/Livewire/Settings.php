<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Livewire;

use App\Contracts\Modul1\Common\ContractException;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\MasterData\PeriodData;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Modules\Modul1\Contracts\Timeline\StageSchedule;
use App\Modules\Modul1\Features\Configuration\Data\ParameterRules;
use App\Modules\Modul1\Features\Configuration\Models\Stage;
use App\Modules\Modul1\Features\Configuration\Services\ConfigurationCopier;
use App\Modules\Modul1\Features\Configuration\Services\ConfigurationScope;
use App\Modules\Modul1\Features\Configuration\Services\FormTemplateService;
use App\Modules\Modul1\Features\Configuration\Services\ProfileService;
use App\Modules\Modul1\Features\Configuration\Services\StageService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Konfigurasi Prodi (Figma K19; FR-M01-01 profil, FR-M01-02 tahapan). Koordinator TA mengubah
 * konfigurasi prodinya pada periode aktif; perubahan nilai menaikkan versi (ConfigurationVersion).
 */
final class Settings extends Component
{
    use WithFileUploads;

    /** Template LA prodi (DOC/DOCX) yang diunduh mahasiswa sebelum mengisi LA mingguan. */
    public $templateLa = null;

    #[Url]
    public string $tab = 'profil';

    /** @var array<string, mixed> */
    public array $p = [];

    public bool $useQuota = false;

    /** Pilihan rantai approval pada tabel tahap. */
    private const RANTAI = ['sv_co' => ['supervisor', 'coordinator'], 'sv' => ['supervisor'], 'co' => ['coordinator'], 'co_sv' => ['coordinator', 'supervisor']];

    /** Empat tahap utama bawaan; masing-masing menjadi tab di Tahapan TA. */
    private const TAHAP_UTAMA = ['Seminar Proposal' => 'ta_1', 'Sidang TA-I' => 'ta_1', 'Seminar Hasil' => 'ta_2', 'Sidang TA-II' => 'ta_2'];

    /** Tahap utama (tab) yang sedang dibuka di Tahapan TA. */
    public ?int $tahapId = null;

    /** Tahap yang dibuka di tab Dokumen Wajib (?tahap=id). */
    #[Url(as: 'tahap')]
    public ?int $dokumenTahapId = null;

    /** Syarat kesiapan maju tahap utama terpilih: minimum MoM disetujui dan minimum LA mingguan tervalidasi. */
    public array $syarat = ['mom' => 0, 'la' => 1];

    /** Kartu yang sedang disunting (id tahap); null + $tambah = kartu baru. */
    public ?int $ubahId = null;

    public bool $tambah = false;

    /** Isian kartu: nama, mode, rantai approval, dan jadwal timeline (tanggal WIB). */
    public array $form = [];

    public ?string $notice = null;

    /** Salin konfigurasi (FR-M01-08). */
    public string $copySource = '';

    public bool $copyOverwrite = false;

    public ?string $problem = null;

    public function mount(ProfileService $profiles, ConfigurationScope $scope): void
    {
        $user = Auth::user();
        abort_unless($user->study_program_id !== null && $scope->canEdit($user, $user->study_program_id), 403);
        $period = $this->period();
        $config = $period ? $profiles->find($user->study_program_id, $period->id) : null;
        $this->p = $config?->parameters ?? [
            'max_group_members' => 3, 'co_supervisor_count' => 1,
            'min_guidance' => ['count' => 8, 'per' => 'phase', 'semester' => 10], 'lecturer_quota' => ['count' => 6, 'per' => 'group'],
            'inactive_weeks_n' => 2, 'la_frequency' => 'weekly', 'la_deadline' => ['day' => 'fri', 'time' => '23:59'],
            'timeline_weeks' => ['first' => 1, 'last' => 22], 'extra_window_label' => 'Tambahan',
            'group_code_format' => 'TA{code}-{period}-{seq:02}',
        ];
        $this->useQuota = ! empty($this->p['lecturer_quota']);
        $this->p['lecturer_quota'] ??= ['count' => 6, 'per' => 'group'];
        $this->p['min_guidance']['semester'] ??= 10;
        $this->tutupForm();
        $this->muatSyarat();
    }

    public function saveProfile(ProfileService $profiles): void
    {
        $this->notice = $this->problem = null;
        $period = $this->period();
        if ($period === null) {
            $this->problem = 'Prodi belum punya periode aktif. Aktifkan periode di Pengaturan → Periode.';

            return;
        }
        $params = $this->p;
        if (! $this->useQuota) {
            $params['lecturer_quota'] = null;
        }
        $rules = collect(ParameterRules::rules())->mapWithKeys(fn ($r, $k) => [str_replace('parameters', 'p', $k) => $r])->all();
        $rules['p.timeline_weeks.last'] = ['required', 'integer', 'gt:p.timeline_weeks.first', 'max:52'];
        $messages = collect(ParameterRules::messages())->mapWithKeys(fn ($m, $k) => [str_replace('parameters', 'p', $k) => $m])->all();
        validator(['p' => $params], $rules, $messages)->validate();

        $config = $profiles->save((int) Auth::user()->study_program_id, $period->id, $params);
        $this->notice = "Konfigurasi disimpan (versi {$config->version}). Kelompok yang sudah berjalan tetap memakai snapshot lamanya.";
    }

    /** Tenggat LA mingguan (tab Tahapan TA). Hanya nilai ini yang disimpan; isian Profil prodi yang belum disimpan tidak ikut. */
    public function simpanLa(ProfileService $profiles): void
    {
        $this->notice = $this->problem = null;
        $period = $this->period();
        $prodi = (int) Auth::user()->study_program_id;
        $config = $period ? $profiles->find($prodi, $period->id) : null;
        if ($config === null) {
            $this->problem = 'Simpan tab Profil prodi dulu.';

            return;
        }
        $rules = ParameterRules::rules();
        $this->validate([
            'p.la_deadline.day' => $rules['parameters.la_deadline.day'],
            'p.la_deadline.time' => $rules['parameters.la_deadline.time'],
        ], [
            'p.la_deadline.day.*' => 'Pilih hari tenggat.',
            'p.la_deadline.time.*' => 'Jam tenggat memakai format 24 jam, mis. 23:59.',
        ]);
        $params = $config->parameters;
        $params['la_deadline'] = ['day' => $this->p['la_deadline']['day'], 'time' => $this->p['la_deadline']['time']];
        $profiles->save($prodi, $period->id, $params);
        $hari = ['mon' => 'Senin', 'tue' => 'Selasa', 'wed' => 'Rabu', 'thu' => 'Kamis', 'fri' => 'Jumat', 'sat' => 'Sabtu', 'sun' => 'Minggu'][$params['la_deadline']['day']];
        $this->notice = "Tenggat LA mingguan disimpan: setiap {$hari} pukul {$params['la_deadline']['time']} WIB.";
    }

    /** Unggah template LA prodi di kotak LA mingguan (12 Des 2026); versi baru menggantikan versi aktif. */
    public function unggahTemplateLa(FormTemplateService $templates, ConfigurationScope $scope): void
    {
        $user = Auth::user();
        $scope->authorizeEdit($user, (int) $user->study_program_id);
        $this->notice = $this->problem = null;
        $this->resetErrorBag('templateLa');
        $period = $this->period();
        if ($period === null) {
            $this->problem = 'Belum ada periode aktif.';

            return;
        }
        if ($this->templateLa === null) {
            $this->addError('templateLa', 'Pilih berkas DOC/DOCX lebih dulu.');

            return;
        }
        try {
            $templates->upload((int) $user->study_program_id, $period->id, 'la', $this->templateLa, $user, 'templateLa');
        } catch (ValidationException $e) {
            $this->addError('templateLa', (string) collect($e->errors())->flatten()->first());

            return;
        }
        $this->reset('templateLa');
        $this->notice = 'Template LA mingguan diperbarui. Mahasiswa mengunduh template ini saat mengunggah LA.';
    }

    public function updatedTahapId(): void
    {
        $this->notice = $this->problem = null;
        $this->tutupForm();
        $this->muatSyarat();
    }

    /** Menyimpan syarat kesiapan maju tahap utama terpilih (berlaku untuk semua kelompok periode ini). */
    public function simpanSyarat(StageService $stages): void
    {
        $this->notice = $this->problem = null;
        $utama = $this->tahapUtama();
        if ($utama === null) {
            return;
        }
        $this->validate([
            'syarat.mom' => ['required', 'integer', 'min:0', 'max:50'],
            'syarat.la' => ['required', 'integer', 'min:1', 'max:30'],
        ], [
            'syarat.mom.*' => 'Minimum MoM 0–50.',
            'syarat.la.*' => 'Minimum LA mingguan 1–30.',
        ]);
        $stages->setMinimums($utama, (int) $this->syarat['mom'], (int) $this->syarat['la']);
        $this->notice = "Syarat kesiapan maju {$utama->name} disimpan: minimal {$this->syarat['mom']} MoM dan {$this->syarat['la']} LA mingguan.";
    }

    private function muatSyarat(): void
    {
        $utama = $this->tahapUtama();
        $this->syarat = [
            'mom' => $utama?->min_mom ?? (int) ($this->p['min_guidance']['count'] ?? 8),
            'la' => max(1, $utama?->min_la ?? 1),
        ];
    }

    /** Membuat empat tahap utama yang belum ada: Seminar Proposal, Sidang TA-I, Seminar Hasil, Sidang TA-II. */
    public function buatTahapUtama(StageService $stages): void
    {
        $this->notice = $this->problem = null;
        $period = $this->period();
        if ($period === null) {
            return;
        }
        $ada = $this->daftarTahap()->map(fn ($s) => mb_strtolower($s->name))->all();
        try {
            foreach (self::TAHAP_UTAMA as $nama => $fase) {
                if (! in_array(mb_strtolower($nama), $ada, true)) {
                    $stages->create((int) Auth::user()->study_program_id, $period->id,
                        ['name' => $nama, 'phase' => $fase, 'mode' => 'approval_chain', 'approval_steps' => self::RANTAI['sv_co']]);
                }
            }
        } catch (ContractException $e) {
            $this->problem = $e->getMessage();

            return;
        }
        $this->tahapId = null;
        $this->muatSyarat();
        $this->notice = 'Tahap utama dibuat.';
    }

    /** Membuka kartu baru di tab terpilih; tahap baru menjadi sub-tahap dari tahap utama tab itu. */
    public function tambahTahap(): void
    {
        $utama = $this->tahapUtama();
        if ($utama === null) {
            return;
        }
        $this->notice = $this->problem = null;
        $this->resetErrorBag();
        $this->ubahId = null;
        $this->tambah = true;
        $this->form = ['name' => '', 'syarat' => '', 'mode' => 'approval_chain', 'rantai' => 'sv_co', 'buka' => '', 'tutup' => ''];
    }

    public function ubahTahap(int $id, StageSchedule $jadwal): void
    {
        $stage = $this->subTahap($id);
        $this->notice = $this->problem = null;
        $this->resetErrorBag();
        if ($stage === null) {
            return;
        }
        $w = $jadwal->windows((int) $stage->academic_period_id, [$id])[$id] ?? ['open' => null, 'close' => null];
        $this->tambah = false;
        $this->ubahId = $id;
        $this->form = [
            'name' => $stage->name, 'syarat' => (string) $stage->prerequisite, 'mode' => $stage->mode,
            'rantai' => $this->rantaiDari($stage), 'buka' => (string) $w['open'], 'tutup' => (string) $w['close'],
        ];
    }

    public function batalForm(): void
    {
        $this->tutupForm();
    }

    /** Menyimpan kartu: tahap (nama, fase, mode, rantai approval) dan jadwalnya di Timeline Kegiatan. */
    public function simpanTahap(StageService $stages, StageSchedule $jadwal): void
    {
        $this->notice = $this->problem = null;
        $period = $this->period();
        $utama = $this->tahapUtama();
        if ($period === null || $utama === null || (! $this->tambah && $this->ubahId === null)) {
            return;
        }
        $this->validate([
            'form.name' => ['required', 'string', 'max:100'],
            'form.mode' => ['required', 'in:approval_chain,timeline_only'],
            'form.rantai' => ['required', 'in:'.implode(',', array_keys(self::RANTAI))],
            'form.syarat' => ['nullable', 'string', 'max:200'],
            'form.buka' => ['nullable', 'date_format:Y-m-d'],
            'form.tutup' => ['nullable', 'date_format:Y-m-d'],
        ], [
            'form.name.required' => 'Nama tahap wajib diisi.',
            'form.name.max' => 'Nama tahap maksimal 100 karakter.',
            'form.syarat.max' => 'Syarat dimulai maksimal 200 karakter.',
            'form.buka.date_format' => 'Tanggal buka tidak valid.',
            'form.tutup.date_format' => 'Tanggal tutup tidak valid.',
        ]);
        $prodi = (int) Auth::user()->study_program_id;
        $f = $this->form;
        $steps = $f['mode'] === 'approval_chain' ? self::RANTAI[$f['rantai']] : [];
        $data = ['name' => trim($f['name']), 'phase' => $utama->phase, 'mode' => $f['mode'], // fase mengikuti tahap utama
            'prerequisite' => $f['syarat'] ?? null];
        try {
            $stage = DB::transaction(function () use ($stages, $jadwal, $prodi, $period, $utama, $data, $steps, $f): Stage {
                try {
                    if ($this->tambah) {
                        $stage = $stages->create($prodi, $period->id, $data + ['approval_steps' => $steps, 'parent_stage_id' => $utama->id]);
                        // Sub-tahap baru ditempatkan tepat sebelum tahap utamanya.
                        $ids = $stages->list($prodi, $period->id)->pluck('id')->map(fn ($v) => (int) $v)->reject(fn ($v) => $v === (int) $stage->id)->values()->all();
                        array_splice($ids, (int) array_search((int) $utama->id, $ids, true), 0, [(int) $stage->id]);
                        $stages->reorder($prodi, $period->id, $ids);
                    } else {
                        $stage = $stages->update($this->subTahap((int) $this->ubahId) ?? abort(403), $data);
                        if ($steps !== [] && $stage->approvalSteps->pluck('approver_role')->all() !== $steps) {
                            $stages->setApprovalSteps($stage, $steps);
                        }
                    }
                } catch (ValidationException $e) {
                    $this->addError('form.name', (string) collect($e->errors())->flatten()->first());
                    throw $e;
                }
                try {
                    $jadwal->schedule($period->id, (int) $stage->id, $stage->name, $f['buka'] ?: null, $f['tutup'] ?: null);
                } catch (ValidationException $e) {
                    foreach ($e->errors() as $k => $m) {
                        $this->addError($k === 'close' ? 'form.tutup' : 'form.buka', (string) ($m[0] ?? ''));
                    }
                    throw $e;
                }

                return $stage;
            });
        } catch (ValidationException) {
            return;
        } catch (ContractException $e) {
            $this->problem = $e->getMessage();

            return;
        }
        $this->notice = $this->tambah ? "Tahap \"{$stage->name}\" ditambahkan ke {$utama->name}." : "Tahap \"{$stage->name}\" disimpan.";
        $this->tutupForm();
    }

    /** Menggeser sub-tahap di dalam tab; tahap utama tetap terakhir. Langsung tersimpan. */
    public function pindahTahap(int $id, int $arah, StageService $stages): void
    {
        $utama = $this->tahapUtama();
        $period = $this->period();
        if ($utama === null || $period === null) {
            return;
        }
        $semua = $this->daftarTahap();
        $anak = $semua->where('parent_stage_id', $utama->id)->pluck('id')->map(fn ($v) => (int) $v)->values()->all();
        $i = array_search($id, $anak, true);
        $j = $i === false ? null : $i + $arah;
        if ($j === null || ! isset($anak[$j])) {
            return;
        }
        [$anak[$i], $anak[$j]] = [$anak[$j], $anak[$i]];
        $urut = [];
        foreach ($semua as $s) {
            if ((int) $s->parent_stage_id === (int) $utama->id) {
                continue;
            }
            if ((int) $s->id === (int) $utama->id) {
                array_push($urut, ...$anak);
            }
            $urut[] = (int) $s->id;
        }
        $stages->reorder((int) Auth::user()->study_program_id, $period->id, $urut);
    }

    /** Hapus permanen sub-tahap beserta kegiatan timeline-nya. Ditolak bila tahap sudah dipakai kelompok. */
    public function hapusTahap(int $id, StageService $stages, StageSchedule $jadwal): void
    {
        $this->notice = $this->problem = null;
        $stage = $this->subTahap($id);
        if ($stage === null) {
            return;
        }
        try {
            DB::transaction(function () use ($stage, $stages, $jadwal): void {
                $jadwal->forgetStage((int) $stage->id);
                $stages->delete($stage);
            });
        } catch (ContractException $e) {
            $this->problem = $e->getMessage().' '.collect($e instanceof RuleViolationException ? $e->reasons : [])->pluck('message')->implode(' ');

            return;
        }
        if ($this->ubahId === $id) {
            $this->tutupForm();
        }
        $this->notice = "Tahap \"{$stage->name}\" dihapus.";
    }

    public function toggleAktif(int $id, StageService $stages): void
    {
        $this->notice = $this->problem = null;
        $stage = $this->subTahap($id);
        if ($stage === null) {
            return;
        }
        $aktif = ! $stage->is_active;
        try {
            $stages->setActive($stage, $aktif);
        } catch (ContractException $e) {
            $this->problem = $e->getMessage();

            return;
        }
        $this->notice = "Tahap \"{$stage->name}\" ".($aktif ? 'diaktifkan.' : 'dinonaktifkan.');
    }

    /** Tahap utama tetap (tidak dapat diubah, dinonaktifkan, atau dihapus); hanya sub-tahap yang dikelola di kartu. */
    private function subTahap(int $id): ?Stage
    {
        $stage = $this->stage($id);
        if ($stage->parent_stage_id === null) {
            $this->problem = 'Tahap utama tidak dapat diubah. Tambahkan tahap di dalamnya.';

            return null;
        }

        return $stage;
    }

    private function tutupForm(): void
    {
        $this->ubahId = null;
        $this->tambah = false;
        $this->form = [];
        $this->resetErrorBag();
    }

    private function rantaiDari(Stage $s): string
    {
        return array_search($s->approvalSteps->pluck('approver_role')->all(), self::RANTAI, true) ?: 'sv_co';
    }

    /**
     * Kartu tab terpilih: tahap yang ditambahkan ke tahap utama itu, berurutan (tahap utama sendiri tidak ditampilkan).
     *
     * @return list<array<string, mixed>>
     */
    private function kartu(): array
    {
        $utama = $this->tahapUtama();
        if ($utama === null) {
            return [];
        }
        $daftar = $this->daftarTahap()->where('parent_stage_id', $utama->id)->values()->all();
        $jadwal = app(StageSchedule::class)->windows((int) $utama->academic_period_id, array_map(fn ($s) => (int) $s->id, $daftar));

        return array_map(fn (Stage $s) => [
            'id' => (int) $s->id, 'name' => $s->name, 'mode' => $s->mode, 'syarat' => $s->prerequisite,
            'rantai' => $this->rantaiDari($s), 'is_active' => (bool) $s->is_active,
            'buka' => $jadwal[$s->id]['open'] ?? null, 'tutup' => $jadwal[$s->id]['close'] ?? null,
        ], $daftar);
    }

    /** @return Collection<int, Stage> */
    private function daftarTahap(): Collection
    {
        $period = $this->period();

        return $period ? app(StageService::class)->list((int) Auth::user()->study_program_id, $period->id) : new Collection;
    }

    private function tahapUtama(): ?Stage
    {
        $utama = $this->daftarTahap()->whereNull('parent_stage_id');

        return $utama->firstWhere('id', $this->tahapId) ?? $utama->first();
    }

    public function copyConfig(ConfigurationCopier $copier, ConfigurationScope $scope): void
    {
        $user = auth()->user();
        abort_unless($user !== null && $scope->canEdit($user, (int) $user->study_program_id), 403);
        $period = $this->period();
        $this->notice = $this->problem = null;
        if ($period === null || $this->copySource === '') {
            $this->problem = 'Pilih periode sumber.';

            return;
        }
        try {
            $n = $copier->copy((int) $user->study_program_id, (int) $this->copySource, $period->id, $this->copyOverwrite);
        } catch (RuleViolationException $e) {
            $this->problem = $e->reasons[0]->message ?? $e->getMessage();

            return;
        }
        $this->mount(app(ProfileService::class), $scope);
        $this->tahapId = null;
        $this->notice = "Konfigurasi disalin: {$n['stages']} tahap, {$n['eligibility_requirements']} syarat kelayakan, {$n['assessment_components']} komponen nilai, {$n['grade_scales']} skala nilai, {$n['timeline_activities']} kegiatan timeline.";
        $this->dispatch('tutup-modal', 'salin-konfigurasi');

    }

    public function render(ProfileService $profiles, FormTemplateService $templates): View
    {
        $user = Auth::user();
        $period = $this->period();
        $tpl = $period ? ($templates->active((int) $user->study_program_id, $period->id)['la'] ?? null) : null;

        return view('modul1-configuration::livewire.settings', [
            'period' => $period,
            'config' => $period ? $profiles->find($user->study_program_id, $period->id) : null,
            'sourcePeriods' => $period ? array_values(array_filter(app(PeriodReader::class)->forStudyProgram((int) $user->study_program_id),
                fn ($p) => $p->id !== $period->id)) : [],
            'programId' => (int) $user->study_program_id,
            'utamaList' => $this->daftarTahap()->whereNull('parent_stage_id')->values(),
            'tahapUtama' => $this->tahapUtama(),
            'kartu' => $this->kartu(),
            'templateLaAktif' => $tpl ? $templates->present($tpl, $user) : null,
            'programCode' => DB::table('study_programs')->where('id', $user->study_program_id)->value('code'),
        ]);
    }

    private function period(): ?PeriodData
    {
        return app(PeriodReader::class)->activePeriod((int) Auth::user()->study_program_id);
    }

    private function stage(int $id): Stage
    {
        $stage = Stage::query()->findOrFail($id);
        abort_unless($stage->study_program_id === Auth::user()->study_program_id, 403);

        return $stage;
    }
}
