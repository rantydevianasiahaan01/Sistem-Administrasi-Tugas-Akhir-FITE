<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\WeeklyReports\Livewire;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Models\User;
use App\Modules\Modul1\Contracts\Workspace\RoomActor;
use App\Modules\Modul1\Features\WeeklyReports\Models\LaFeedback;
use App\Modules\Modul1\Features\WeeklyReports\Models\WeeklyReport;
use App\Modules\Modul1\Features\WeeklyReports\Services\WeeklyReportService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Tab "LA Mingguan" ruang kelompok (HTML v6 TabLA; FR-M04-06/-12/-13/-14). */
final class WeeklyReportRoom extends Component
{
    use WithFileUploads;

    public int $groupId;

    #[Url(as: 'w')]
    public string $minggu = '';

    public string $notice = '';

    public int $laWeek = 0;

    public $berkas = null;

    /** LA bertanda tangan Pembimbing 1. */
    public $berkasTtd = null;

    public ?int $targetId = null;

    public string $alasan = '';

    public string $fbTipe = '';

    public string $fbIsi = '';

    public function mount(int $groupId): void
    {
        $this->groupId = $groupId;
        abort_unless($this->actor()->canView(), 403, Auth::user()?->isCoordinator() ? 'Hanya Koordinator TA prodi yang memvalidasi MoM/LA.' : 'Anda tidak terdaftar di kelompok ini.'); // DEF-M03-001
    }

    public function bukaUnggah(int $week): void
    {
        $this->laWeek = $week;
        $this->reset('berkas');
        $this->resetValidation();
        $this->dispatch('buka-modal', 'unggah-la');
    }

    public function unggah(WeeklyReportService $svc): void
    {
        $this->run(function () use ($svc) {
            $la = $svc->submit($this->actor(), $this->laWeek, $this->berkas);
            $this->reset('berkas');
            $this->tutup('unggah-la', 'LA minggu ke-'.$la->week_number.' terkirim'.($la->is_late ? ' dengan label Terlambat.' : '.'));
        }, ['file' => 'berkas', 'week' => 'berkas']);
    }

    public function buka(int $id, string $modal): void
    {
        $this->targetId = $id;
        $this->reset(['alasan', 'fbTipe', 'fbIsi', 'berkasTtd']);
        $this->resetValidation();
        $this->dispatch('buka-modal', $modal);
    }

    public function setujui(WeeklyReportService $svc): void
    {
        $this->run(function () use ($svc) {
            $svc->approve($this->actor(), $this->la(), $this->berkasTtd);
            $this->reset('berkasTtd');
            $this->tutup('setujui-la', 'LA bertanda tangan terkirim dan diteruskan ke Koordinator TA untuk divalidasi.');
        }, ['signed' => 'berkasTtd', 'file' => 'berkasTtd']);
    }

    public function kembalikan(WeeklyReportService $svc): void
    {
        $this->run(function () use ($svc) {
            $svc->return($this->actor(), $this->la(), $this->alasan);
            $this->tutup('kembalikan-la', 'LA dikembalikan.');
        }, ['note' => 'alasan']);
    }

    public function validasi(WeeklyReportService $svc): void
    {
        $this->run(function () use ($svc) {
            $svc->validate($this->actor(), $this->la(), $this->fbTipe, $this->fbIsi);
            $this->tutup('validasi-la', 'LA divalidasi dan feedback terkirim.');
        }, ['type' => 'fbTipe', 'content' => 'fbIsi']);
    }

    public function kembalikanKoor(WeeklyReportService $svc): void
    {
        $this->run(function () use ($svc) {
            $svc->returnByCoordinator($this->actor(), $this->la(), $this->alasan);
            $this->tutup('kembalikan-la-koor', 'LA dikembalikan ke kelompok.');
        }, ['note' => 'alasan']);
    }

    public function batalkan(WeeklyReportService $svc): void
    {
        $this->run(function () use ($svc) {
            $svc->cancel($this->actor(), $this->la(), $this->alasan);
            $this->tutup('batal-la', 'LA dibatalkan; kelompok diminta mengunggah ulang.');
        }, ['reason' => 'alasan']);
    }

    public function beriFeedback(WeeklyReportService $svc): void
    {
        $this->run(function () use ($svc) {
            $svc->feedback($this->actor(), $this->la(), $this->fbTipe, $this->fbIsi);
            $this->tutup('feedback-la', 'Feedback tersimpan dan dikirim ke anggota serta pembimbing.');
        }, ['type' => 'fbTipe', 'content' => 'fbIsi']);
    }

    public function render(WeeklyReportService $svc): View
    {
        $actor = $this->actor();
        $group = $actor->group;
        $current = $svc->currentWeek($group);
        $la = $svc->forGroup($group->id);
        // Mulai dari minggu bimbingan aktif; LA lama yang sudah ada tetap ditampilkan.
        $first = min([$svc->firstWeek($group), ...array_keys($la)] ?: [1]);
        $weeks = range($current, max(1, min($first, $current)));
        $allWeeks = $weeks;
        if ($this->minggu !== '' && ctype_digit($this->minggu)) {
            $weeks = array_values(array_filter($weeks, fn ($w) => $w === (int) $this->minggu));
        }
        $names = User::query()->whereIn('id', array_merge(
            array_map(fn ($l) => $l->lecturerId, $group->lecturers), array_map(fn ($m) => $m->studentId, $group->members),
        ))->pluck('name', 'id');

        return view('modul1-weekly-reports::livewire.weekly-report-room', [
            'actor' => $actor, 'group' => $group, 'weeks' => $weeks, 'allWeeks' => $allWeeks, 'la' => $la,
            'svc' => $svc, 'setting' => $svc->deadlineSetting($group), 'nama' => $names, 'types' => LaFeedback::TYPES,
            'counts' => ['la' => $svc->pendingFor($actor)], 'mulai' => $svc->firstWeek($group),
        ]);
    }

    private function la(): WeeklyReport
    {
        return WeeklyReport::query()->where('ta_group_id', $this->groupId)->findOrFail((int) $this->targetId);
    }

    private function actor(): RoomActor
    {
        $gate = app(GroupAccessGate::class);
        /** @var User $user */
        $user = Auth::user();

        return RoomActor::of($gate, $gate->summary($this->groupId), $user);
    }

    private function tutup(string $modal, string $notice): void
    {
        $this->notice = $notice;
        $this->dispatch('tutup-modal', $modal);
    }

    /** @param array<string,string> $map */
    private function run(callable $fn, array $map = []): void
    {
        $this->resetValidation();
        try {
            $fn();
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
