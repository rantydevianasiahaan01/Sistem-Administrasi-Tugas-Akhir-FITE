<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Guidance\Livewire;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Contracts\Workspace\RoomActor;
use App\Modules\Modul1\Features\Guidance\Models\ActionItem;
use App\Modules\Modul1\Features\Guidance\Models\GuidanceSchedule;
use App\Modules\Modul1\Features\Guidance\Models\MeetingMinute;
use App\Modules\Modul1\Features\Guidance\Services\GuidanceProgressService;
use App\Modules\Modul1\Features\Guidance\Services\MeetingMinuteService;
use App\Modules\Modul1\Features\Guidance\Services\ScheduleService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Tab "Bimbingan & MoM" ruang kelompok (HTML v6 Stack Jadwal + MoM; FR-M04-01..04).
 * Tombol muncul sesuai peran: anggota (ajukan, terima usulan, batal, unggah MoM), Pembimbing tujuan (konfirmasi,
 * usulkan waktu lain, tolak), Pembimbing Utama (setujui / kembalikan MoM), Koordinator (validasi + feedback / kembalikan MoM
 * yang disetujui Pembimbing 1, beri feedback, batalkan MoM tervalidasi).
 */
final class GuidanceRoom extends Component
{
    use WithFileUploads;

    public int $groupId;

    public string $notice = '';

    // Ajukan jadwal
    public string $jadwalWaktu = '';

    public string $jadwalDosen = '';

    public string $jadwalMode = 'offline';

    public string $jadwalTempat = '';

    public string $jadwalAgenda = '';

    // Tanggapan pembimbing / koordinator
    public ?int $targetId = null;

    public string $alasan = '';

    public string $usulanWaktu = '';

    // Feedback Koordinator TA (MoM)
    public string $fbTipe = '';

    public string $fbIsi = '';

    // Unggah MoM
    public ?int $momJadwal = null;

    public ?int $momUlang = null;

    public string $momTanggal = '';

    public string $momMulai = '';

    public string $momSelesai = '';

    public string $momTempat = '';

    /** @var array<int|string,string> */
    public array $momHadir = [];

    /** @var list<int|string> */
    public array $momDosen = [];

    public string $momTindak = '';

    public $momFile = null;

    public function mount(int $groupId): void
    {
        $this->groupId = $groupId;
        $msg = request()->routeIs('m1.groups.moms')
            ? (Auth::user()?->isCoordinator() ? 'Hanya Koordinator TA prodi yang memvalidasi MoM/LA.' : 'Hanya anggota kelompok yang dapat mengunggah MoM.')
            : (Auth::user()?->account_type === AccountType::Student
                ? 'Hanya anggota kelompok yang dapat mengajukan jadwal.'
                : 'Hanya pembimbing tujuan yang dapat menanggapi jadwal ini.');
        abort_unless($this->actor()->canView(), 403, $msg);
    }

    public function ajukanJadwal(ScheduleService $svc): void
    {
        $this->run(function () use ($svc) {
            $svc->propose($this->actor(), ['lecturer_id' => $this->jadwalDosen, 'scheduled_at' => $this->jadwalWaktu,
                'mode' => $this->jadwalMode, 'location_or_link' => $this->jadwalTempat, 'agenda' => $this->jadwalAgenda]);
            $this->reset(['jadwalWaktu', 'jadwalTempat', 'jadwalAgenda']);
            $this->tutup('ajukan-jadwal', 'Jadwal diajukan. Menunggu konfirmasi pembimbing.');
        }, ['lecturer_id' => 'jadwalDosen', 'scheduled_at' => 'jadwalWaktu', 'mode' => 'jadwalMode', 'location_or_link' => 'jadwalTempat', 'agenda' => 'jadwalAgenda']);
    }

    public function konfirmasi(int $id, ScheduleService $svc): void
    {
        $this->run(fn () => $svc->confirm($this->actor(), $this->schedule($id)) || true, [], 'Jadwal dikonfirmasi. Anggota diberi notifikasi.');
    }

    public function bukaTanggapan(int $id, string $modal): void
    {
        $this->targetId = $id;
        $this->reset(['alasan', 'usulanWaktu', 'fbTipe', 'fbIsi']);
        $this->resetValidation();
        $this->dispatch('buka-modal', $modal);
    }

    public function tolak(ScheduleService $svc): void
    {
        $this->run(function () use ($svc) {
            $svc->reject($this->actor(), $this->schedule((int) $this->targetId), $this->alasan);
            $this->tutup('tolak-jadwal', 'Jadwal ditolak.');
        }, ['reason' => 'alasan']);
    }

    public function usulkan(ScheduleService $svc): void
    {
        $this->run(function () use ($svc) {
            $svc->reschedule($this->actor(), $this->schedule((int) $this->targetId), $this->usulanWaktu);
            $this->tutup('usul-jadwal', 'Usulan waktu dikirim ke kelompok.');
        }, ['proposed_at' => 'usulanWaktu']);
    }

    public function terimaUsulan(int $id, ScheduleService $svc): void
    {
        $this->run(fn () => $svc->acceptReschedule($this->actor(), $this->schedule($id)) || true, [], 'Jadwal dikonfirmasi pada waktu usulan pembimbing.');
    }

    public function batalJadwal(int $id, ScheduleService $svc): void
    {
        $this->run(fn () => $svc->cancel($this->actor(), $this->schedule($id)) || true, [], 'Pengajuan jadwal dibatalkan.');
    }

    public function bukaMom(?int $jadwalId = null, ?int $ulangId = null): void
    {
        $this->resetValidation();
        $this->reset(['momFile', 'momTindak']);
        $actor = $this->actor();
        $this->momUlang = $ulangId;
        $this->momHadir = [];
        foreach ($actor->group->members as $m) {
            $this->momHadir[$m->studentId] = 'present';
        }
        if ($ulangId !== null) {
            $mom = MeetingMinute::query()->with(['attendances', 'actionItems'])->where('ta_group_id', $this->groupId)->findOrFail($ulangId);
            $this->momJadwal = $mom->guidance_schedule_id;
            $this->momTanggal = $mom->meeting_date->toDateString();
            $this->momMulai = substr((string) $mom->start_time, 0, 5);
            $this->momSelesai = substr((string) $mom->end_time, 0, 5);
            $this->momTempat = $mom->place_mode;
            foreach ($mom->attendances as $a) {
                if ($a->participant_type === 'member') {
                    $this->momHadir[$a->user_id] = $a->attendance_status;
                }
            }
            $this->momDosen = $mom->attendances->where('participant_type', 'lecturer')->pluck('user_id')->map(fn ($v) => (string) $v)->values()->all();
            $this->momTindak = $mom->actionItems->pluck('description')->join("\n");
        } else {
            $this->isiDariSesi($jadwalId !== null ? $this->schedule($jadwalId) : null);
        }
        $this->dispatch('buka-modal', 'unggah-mom');
    }

    /** Memilih sesi di formulir MoM langsung mengisi tanggal, jam, tempat, dan dosen narasumber dari sesi itu. */
    public function updatedMomJadwal(mixed $value): void
    {
        if ($this->momUlang !== null) {
            return; // unggah ulang: sesi terkunci pada MoM yang dikoreksi
        }
        $this->isiDariSesi(filled($value) ? $this->schedule((int) $value) : null);
        $this->resetValidation(['momJadwal', 'momTanggal', 'momMulai', 'momSelesai', 'momTempat', 'momDosen']);
    }

    private function isiDariSesi(?GuidanceSchedule $s): void
    {
        $this->momJadwal = $s?->id;
        $at = $s?->scheduled_at->setTimezone('Asia/Jakarta');
        $this->momTanggal = $at?->toDateString() ?? CarbonImmutable::now('Asia/Jakarta')->toDateString();
        $this->momMulai = $at?->format('H:i') ?? '';
        $this->momSelesai = $at?->addHour()->format('H:i') ?? '';
        $this->momTempat = $s ? ($s->mode === 'online' ? 'Daring · ' : 'Luring · ').$s->location_or_link : '';
        $p1 = collect($this->actor()->group->lecturers)->first(fn ($l) => $l->role->value === 'primary_supervisor');
        $this->momDosen = $s ? [(string) $s->lecturer_id] : ($p1 ? [(string) $p1->lecturerId] : []);
    }

    public function kirimMom(MeetingMinuteService $svc): void
    {
        $this->run(function () use ($svc) {
            $ulang = $this->momUlang ? MeetingMinute::query()->where('ta_group_id', $this->groupId)->findOrFail($this->momUlang) : null;
            $mom = $svc->submit($this->actor(), [
                'guidance_schedule_id' => $this->momJadwal, 'meeting_date' => $this->momTanggal, 'start_time' => $this->momMulai,
                'end_time' => $this->momSelesai, 'place_mode' => $this->momTempat, 'attendances' => $this->momHadir,
                'lecturers' => $this->momDosen, 'actions' => explode("\n", $this->momTindak),
            ], $this->momFile, $ulang);
            $this->reset(['momFile', 'momUlang', 'momTindak']);
            $this->tutup('unggah-mom', "MoM {$mom->code()} terkirim · Menunggu persetujuan Pembimbing Utama.");
        }, ['guidance_schedule_id' => 'momJadwal', 'meeting_date' => 'momTanggal', 'start_time' => 'momMulai', 'end_time' => 'momSelesai',
            'place_mode' => 'momTempat', 'attendances' => 'momHadir', 'lecturers' => 'momDosen', 'actions' => 'momTindak', 'file' => 'momFile']);
    }

    public function setujuiMom(MeetingMinuteService $svc): void
    {
        $this->run(function () use ($svc) {
            $svc->approve($this->actor(), $this->mom((int) $this->targetId));
            $this->tutup('setujui-mom', 'MoM disetujui dan diteruskan ke Koordinator TA untuk divalidasi.');
        });
    }

    public function kembalikanMom(MeetingMinuteService $svc): void
    {
        $this->run(function () use ($svc) {
            $svc->return($this->actor(), $this->mom((int) $this->targetId), $this->alasan);
            $this->tutup('kembalikan-mom', 'MoM dikembalikan ke kelompok.');
        }, ['note' => 'alasan']);
    }

    public function validasiMom(MeetingMinuteService $svc): void
    {
        $this->run(function () use ($svc) {
            $svc->validate($this->actor(), $this->mom((int) $this->targetId), $this->fbTipe, $this->fbIsi);
            $this->tutup('validasi-mom', $this->fbTipe !== '' ? 'MoM divalidasi dan feedback dikirim.' : 'MoM divalidasi.');
        }, ['fbType' => 'fbTipe', 'fbContent' => 'fbIsi']);
    }

    public function kembalikanMomKoor(MeetingMinuteService $svc): void
    {
        $this->run(function () use ($svc) {
            $svc->returnByCoordinator($this->actor(), $this->mom((int) $this->targetId), $this->alasan);
            $this->tutup('kembalikan-mom-koor', 'MoM dikembalikan ke kelompok.');
        }, ['note' => 'alasan']);
    }

    public function kirimFeedbackMom(MeetingMinuteService $svc): void
    {
        $this->run(function () use ($svc) {
            $svc->feedback($this->actor(), $this->mom((int) $this->targetId), $this->fbTipe, $this->fbIsi);
            $this->tutup('feedback-mom', 'Feedback dikirim ke kelompok dan pembimbing.');
        }, ['fbType' => 'fbTipe', 'fbContent' => 'fbIsi']);
    }

    public function batalkanMom(MeetingMinuteService $svc): void
    {
        $this->run(function () use ($svc) {
            $svc->cancel($this->actor(), $this->mom((int) $this->targetId), $this->alasan);
            $this->tutup('batal-mom', 'MoM dibatalkan dan tidak dihitung bimbingan valid.');
        }, ['reason' => 'alasan']);
    }

    public function tandaiTindak(int $id, bool $done, MeetingMinuteService $svc): void
    {
        $item = ActionItem::query()->findOrFail($id);
        $svc->toggleAction($this->actor(), $item, $done);
        $this->notice = $done ? 'Action item ditandai selesai.' : 'Action item dibuka kembali.';
    }

    public function render(ScheduleService $schedules, MeetingMinuteService $moms, GuidanceProgressService $progress): View
    {
        $actor = $this->actor();
        $lecturers = collect($actor->group->lecturers)->filter(fn ($l) => in_array($l->role->value, ['primary_supervisor', 'secondary_supervisor'], true))->values();
        $names = User::query()->whereIn('id', array_merge($lecturers->pluck('lecturerId')->all(), array_map(fn ($m) => $m->studentId, $actor->group->members)))
            ->pluck('name', 'id');
        $list = $moms->forGroup($this->groupId);
        $openActions = collect($list)->where('status', 'approved')->flatMap(fn ($m) => $m->actionItems->where('status', 'open')->map(fn ($a) => ['item' => $a, 'mom' => $m]))->values();

        return view('modul1-guidance::livewire.guidance-room', [
            'actor' => $actor,
            'group' => $actor->group,
            'jadwal' => $schedules->forGroup($this->groupId),
            'sesiTanpaMom' => $schedules->confirmedWithoutMom($this->groupId),
            'mom' => $list,
            'openActions' => $openActions,
            'pembimbing' => $lecturers,
            'nama' => $names,
            'progres' => $progress->forGroup($actor->group),
            'counts' => ['bimbingan' => $schedules->pendingFor($actor) + $moms->pendingFor($actor)],
        ]);
    }

    private function actor(): RoomActor
    {
        $gate = app(GroupAccessGate::class);
        /** @var User $user */
        $user = Auth::user();

        return RoomActor::of($gate, $gate->summary($this->groupId), $user);
    }

    private function schedule(int $id): GuidanceSchedule
    {
        return GuidanceSchedule::query()->where('ta_group_id', $this->groupId)->findOrFail($id);
    }

    private function mom(int $id): MeetingMinute
    {
        return MeetingMinute::query()->where('ta_group_id', $this->groupId)->findOrFail($id);
    }

    private function tutup(string $modal, string $notice): void
    {
        $this->notice = $notice;
        $this->dispatch('tutup-modal', $modal);
    }

    /**
     * Jalankan aksi layanan; galat validasi dipetakan ke properti form, pelanggaran aturan ditampilkan di atas.
     *
     * @param  array<string,string>  $map  kunci galat layanan => properti Livewire
     */
    private function run(callable $fn, array $map = [], ?string $notice = null): void
    {
        $this->resetValidation();
        $this->notice = ''; // pesan aksi sebelumnya tidak ikut tampil bersama hasil aksi baru
        try {
            $fn();
            if ($notice !== null) {
                $this->notice = $notice;
            }
        } catch (ValidationException $e) {
            foreach ($e->errors() as $key => $messages) {
                $this->addError($map[$key] ?? $key, $messages[0]);
            }
        } catch (RuleViolationException $e) {
            $this->addError('aksi', $e->reasons[0]->message ?? $e->getMessage());
            $this->dispatch('tutup-modal');
        }
    }
}
