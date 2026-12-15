<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Scheduling\Livewire;

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Models\User;
use App\Modules\Modul2\Features\Scheduling\Data\CoordinatorScheduleItem;
use App\Modules\Modul2\Features\Scheduling\Services\CoordinatorScheduleService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Halaman Penjadwalan Seminar/Sidang Koordinator TA (M07, Figma K13, K29–K31), route m2.schedules.index.
 *
 * Mode daftar (Perlu dijadwalkan · Sudah dijadwalkan) per tab kegiatan, dan mode detail "Tetapkan tanggal dan jam"
 * untuk penetapan awal (diteruskan ke BAAF) atau ubah jadwal (modal "Ubah jadwal?" dengan alasan wajib).
 *
 * Simulasi (hanya local/testing, tanpa menyentuh basis data):
 * ?simulasi=antrean|diteruskan|detail|ubah&tahap=sempro|ta1|semhas|ta2.
 */
final class CoordinatorSchedulingPage extends Component
{
    #[Url(as: 'tahap', except: 'sempro')]
    public string $tab = 'sempro';

    /** id assessment_submissions yang sedang dibuka; negatif untuk data simulasi. */
    #[Url(as: 'pengajuan', except: null)]
    public ?int $detailId = null;

    #[Url(as: 'simulasi', except: '')]
    public string $simulasi = '';

    public string $tanggal = '';

    public string $jamMulai = '08:00';

    public string $jamSelesai = '10:00';

    public string $alasan = '';

    public bool $modalUbah = false;

    public bool $modalTetapkan = false;

    public ?string $pesanSukses = null;

    public ?string $pesanGalat = null;

    public function mount(CoordinatorScheduleService $service): void
    {
        try {
            $service->authorizeCoordinator($this->user());
        } catch (NotAuthorizedException $e) {
            abort(403, $e->getMessage());
        }

        if (! array_key_exists($this->tab, CoordinatorScheduleService::TABS)) {
            $this->tab = 'sempro';
        }

        $this->simulasi = strtolower(trim($this->simulasi));
        if (! $this->isSimulation()) {
            $this->simulasi = '';
        }

        if ($this->isSimulation()) {
            $this->applySimulation();

            return;
        }

        if ($this->detailId !== null) {
            $item = $this->loadDetail($service, $this->detailId);
            $this->tab = $item->tab;
            $this->fillForm($item);
        }
    }

    public function pilihTab(string $tab): void
    {
        if (! array_key_exists($tab, CoordinatorScheduleService::TABS)) {
            return;
        }

        $this->tab = $tab;
        $this->pesanSukses = null;
        $this->kembaliKeDaftar();
    }

    public function bukaDetail(int $submissionId, CoordinatorScheduleService $service): void
    {
        $this->resetDetailState();
        $this->pesanSukses = null;

        $item = $this->isSimulation() ? $this->findSample($service, $submissionId) : $this->loadDetail($service, $submissionId);
        if ($item === null) {
            return;
        }

        $this->detailId = $item->submissionId;
        $this->fillForm($item);
    }

    public function kembaliKeDaftar(): void
    {
        $this->resetDetailState();
        $this->detailId = null;
    }

    /** Dipanggil pemilih jam (Alpine): bagian 'jam' atau 'menit' dari jam mulai/selesai. */
    public function aturJam(string $field, string $part, string $value): void
    {
        if (! in_array($field, ['jamMulai', 'jamSelesai'], true) || ! preg_match('/^\d{2}$/', $value)) {
            return;
        }

        $current = CoordinatorScheduleService::normalizeTime($this->{$field}) ?? '08:00';
        [$h, $m] = explode(':', $current);
        $candidate = $part === 'jam' ? "{$value}:{$m}" : "{$h}:{$value}";

        if (CoordinatorScheduleService::normalizeTime($candidate) !== null) {
            $this->{$field} = $candidate;
            $this->resetErrorBag([$field, 'jamSelesai']);
        }
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['tanggal', 'jamMulai', 'jamSelesai', 'alasan'], true)) {
            $this->resetErrorBag($property);
            $this->pesanGalat = null;
        }
    }

    /** Mode penetapan awal: periksa slot lalu buka modal konfirmasi "Tetapkan jadwal?". */
    public function bukaModalTetapkan(): void
    {
        $this->resetErrorBag();
        $this->pesanGalat = null;

        if ($this->detailId !== null && $this->validSlot()) {
            $this->modalTetapkan = true;
        }
    }

    public function tutupModalTetapkan(): void
    {
        $this->modalTetapkan = false;
    }

    /** Mode penetapan awal (dari modal konfirmasi): simpan jadwal lalu teruskan ke BAAF. */
    public function tetapkanJadwal(CoordinatorScheduleService $service): void
    {
        if ($this->detailId === null) {
            return;
        }

        $this->resetErrorBag();
        $this->pesanGalat = null;
        $this->modalTetapkan = false;

        if ($this->isSimulation()) {
            if ($this->validSlot()) {
                $this->simulasi = 'diteruskan';
                $this->finish('Jadwal TAIF-1 ditetapkan dan diteruskan ke BAAF untuk ruang dan tautan Zoom.');
            }

            return;
        }

        try {
            $item = $service->assign($this->user(), $this->detailId, $this->tanggal, $this->jamMulai, $this->jamSelesai);
            $this->finish("Jadwal {$item->groupCode} ditetapkan dan diteruskan ke BAAF untuk ruang dan tautan Zoom.");
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());
        } catch (RuleViolationException $e) {
            $this->pesanGalat = $e->getMessage();
        } catch (NotAuthorizedException $e) {
            abort(403, $e->getMessage());
        } catch (ResourceNotFoundException) {
            abort(404);
        }
    }

    /** Mode ubah jadwal: periksa slot baru lalu buka modal "Ubah jadwal?". */
    public function bukaModalUbah(): void
    {
        $this->resetErrorBag();
        $this->pesanGalat = null;

        if ($this->validSlot()) {
            $this->modalUbah = true;
        }
    }

    public function tutupModalUbah(): void
    {
        $this->modalUbah = false;
        $this->resetErrorBag('alasan');
    }

    public function simpanPerubahan(CoordinatorScheduleService $service): void
    {
        if ($this->detailId === null) {
            return;
        }

        if (trim($this->alasan) === '') {
            $this->addError('alasan', 'Alasan perubahan jadwal wajib diisi.');

            return;
        }

        if ($this->isSimulation()) {
            if ($this->validSlot()) {
                $this->modalUbah = false;
                $this->finish('Perubahan jadwal TAIF-1 disimpan. Mahasiswa, dosen, dan BAAF menerima notifikasi.');
            }

            return;
        }

        try {
            $item = $service->reschedule($this->user(), $this->detailId, $this->tanggal, $this->jamMulai, $this->jamSelesai, $this->alasan);
            $this->modalUbah = false;
            $this->finish($item->isPublished()
                ? "Perubahan jadwal {$item->groupCode} disimpan. Mahasiswa, dosen, dan BAAF menerima notifikasi."
                : "Perubahan jadwal {$item->groupCode} disimpan. BAAF menerima notifikasi; mahasiswa dan dosen diberi tahu saat jadwal dipublikasikan.");
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());
            if (! $e->validator->errors()->has('alasan')) {
                $this->modalUbah = false;
            }
        } catch (RuleViolationException $e) {
            $this->modalUbah = false;
            $this->pesanGalat = $e->getMessage();
        } catch (NotAuthorizedException $e) {
            abort(403, $e->getMessage());
        } catch (ResourceNotFoundException) {
            abort(404);
        }
    }

    public function render(CoordinatorScheduleService $service): View
    {
        $user = $this->user();

        if ($this->isSimulation()) {
            $sample = $service->sample($this->simulasi, $this->tab) ?? ['queue' => [], 'scheduled' => []];
            $queueAll = $sample['queue'];
            $scheduled = $sample['scheduled'];
            // Simulasi: antrean hanya pada tahap yang sedang dibuka (badge tab mengikuti).
            $counts = CoordinatorScheduleService::countsByTab($queueAll);
            $queue = $queueAll;
        } else {
            try {
                $queueAll = $service->queue($user);
                $scheduled = $service->scheduled($user, $this->tab);
            } catch (NotAuthorizedException $e) {
                abort(403, $e->getMessage());
            }
            $counts = CoordinatorScheduleService::countsByTab($queueAll);
            $queue = array_values(array_filter($queueAll, fn (CoordinatorScheduleItem $i): bool => $i->tab === $this->tab));
        }

        $detail = null;
        if ($this->detailId !== null) {
            $detail = $this->isSimulation() ? $this->findSample($service, $this->detailId) : $this->loadDetail($service, $this->detailId);
        }

        $start = CoordinatorScheduleService::normalizeTime($this->jamMulai);
        $end = CoordinatorScheduleService::normalizeTime($this->jamSelesai);

        return view('modul2-scheduling::livewire.coordinator-scheduling-page', [
            'tabs' => CoordinatorScheduleService::TABS,
            'tabName' => CoordinatorScheduleService::TABS[$this->tab],
            'counts' => $counts,
            'queue' => $queue,
            'scheduled' => $scheduled,
            'detail' => $detail,
            'previewDate' => CoordinatorScheduleService::longDate($this->tanggal),
            'previewTime' => $start !== null && $end !== null && $end > $start
                ? str_replace(':', '.', $start).'–'.str_replace(':', '.', $end).' WIB'
                : null,
            'duration' => CoordinatorScheduleService::durationLabel($this->jamMulai, $this->jamSelesai),
            'hours' => array_map(static fn (int $h): string => str_pad((string) $h, 2, '0', STR_PAD_LEFT), range(0, 23)),
            'minutes' => ['00', '15', '30', '45'],
        ]);
    }

    private function isSimulation(): bool
    {
        return $this->simulasi !== ''
            && app()->environment(['local', 'testing'])
            && in_array($this->simulasi, CoordinatorScheduleService::SIM_SCENARIOS, true);
    }

    private function applySimulation(): void
    {
        $this->detailId = null;

        if ($this->simulasi === 'detail') {
            $this->detailId = -1;
            [$this->tanggal, $this->jamMulai, $this->jamSelesai] = CoordinatorScheduleService::SAMPLE_FORM[$this->tab];
        }

        if ($this->simulasi === 'ubah') {
            $this->detailId = -1;
            [$this->tanggal, $this->jamMulai, $this->jamSelesai, $this->alasan] = CoordinatorScheduleService::SAMPLE_RESCHEDULE;
            $this->modalUbah = true;
        }
    }

    private function findSample(CoordinatorScheduleService $service, int $id): ?CoordinatorScheduleItem
    {
        $sample = $service->sample($this->simulasi, $this->tab) ?? ['queue' => [], 'scheduled' => []];
        foreach ([...$sample['queue'], ...$sample['scheduled']] as $item) {
            if ($item->submissionId === $id) {
                return $item;
            }
        }

        return null;
    }

    private function loadDetail(CoordinatorScheduleService $service, int $submissionId): CoordinatorScheduleItem
    {
        try {
            return $service->find($this->user(), $submissionId);
        } catch (NotAuthorizedException $e) {
            abort(403, $e->getMessage());
        } catch (ResourceNotFoundException) {
            abort(404);
        }
    }

    private function fillForm(CoordinatorScheduleItem $item): void
    {
        if ($item->isScheduled()) {
            $this->tanggal = $item->examDate?->toDateString() ?? '';
            $this->jamMulai = $item->startTime ?? '08:00';
            $this->jamSelesai = $item->endTime ?? '10:00';

            return;
        }

        if ($item->isSimulated()) {
            [$this->tanggal, $this->jamMulai, $this->jamSelesai] = CoordinatorScheduleService::SAMPLE_FORM[$item->tab];

            return;
        }

        $this->tanggal = '';
        $this->jamMulai = '08:00';
        $this->jamSelesai = '10:00';
    }

    private function validSlot(): bool
    {
        try {
            CoordinatorScheduleService::validateSlot($this->tanggal, $this->jamMulai, $this->jamSelesai);

            return true;
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return false;
        }
    }

    private function finish(string $message): void
    {
        $this->kembaliKeDaftar();
        $this->pesanSukses = $message;
    }

    private function resetDetailState(): void
    {
        $this->modalUbah = false;
        $this->modalTetapkan = false;
        $this->alasan = '';
        $this->pesanGalat = null;
        $this->tanggal = '';
        $this->jamMulai = '08:00';
        $this->jamSelesai = '10:00';
        $this->resetErrorBag();
    }

    private function user(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
