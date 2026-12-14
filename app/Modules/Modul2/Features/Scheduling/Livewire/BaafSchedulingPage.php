<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Scheduling\Livewire;

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\MasterData\RoomData;
use App\Models\User;
use App\Modules\Modul2\Features\Scheduling\Data\CoordinatorScheduleItem;
use App\Modules\Modul2\Features\Scheduling\Services\BaafScheduleService;
use App\Modules\Modul2\Features\Scheduling\Services\CoordinatorScheduleService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Halaman Ruang & Tautan Zoom BAAF (M07 F07.2, Figma B05, B16–B18), route m2.schedules.index untuk BAAF.
 *
 * Mode daftar (Perlu ruang & tautan Zoom · Sudah dipublikasikan) per tab kegiatan, dan mode detail dengan formulir
 * "Ruang & tautan Zoom": penetapan awal (Simpan & publikasikan jadwal) atau perbarui ruang & tautan (modal
 * "Perbarui ruang & tautan?" dengan alasan wajib). Cakupan: seluruh prodi FITE.
 *
 * Simulasi (hanya local/testing, tanpa menyentuh basis data):
 * ?simulasi=antrean|dipublikasikan|detail|tinjau|perbarui&tahap=sempro|ta1|semhas|ta2.
 */
final class BaafSchedulingPage extends Component
{
    #[Url(as: 'tahap', except: 'sempro')]
    public string $tab = 'sempro';

    /** id assessment_submissions yang sedang dibuka; negatif untuk data simulasi. */
    #[Url(as: 'pengajuan', except: null)]
    public ?int $detailId = null;

    #[Url(as: 'simulasi', except: '')]
    public string $simulasi = '';

    /** id ruang terpilih (string dari <select>). */
    public string $ruangId = '';

    public string $tautanZoom = '';

    public string $alasan = '';

    public bool $modalPerbarui = false;

    public bool $modalPublikasi = false;

    public ?string $pesanSukses = null;

    public ?string $pesanGalat = null;

    public function mount(BaafScheduleService $service): void
    {
        try {
            $service->authorizeBaaf($this->user());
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
            $this->applySimulation($service);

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

    public function bukaDetail(int $submissionId, BaafScheduleService $service): void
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

    public function updated(string $property): void
    {
        if (in_array($property, ['ruangId', 'tautanZoom', 'alasan'], true)) {
            $this->resetErrorBag($property);
            $this->pesanGalat = null;
        }
    }

    /** Mode penetapan awal: periksa ruang & tautan lalu buka modal konfirmasi "Publikasikan jadwal?". */
    public function bukaModalPublikasi(BaafScheduleService $service): void
    {
        if ($this->detailId === null) {
            return;
        }

        $this->resetErrorBag();
        $this->pesanGalat = null;

        if ($this->isSimulation()) {
            $this->modalPublikasi = $this->validSimulatedVenue();

            return;
        }

        try {
            $service->validateVenue($this->ruangId, $this->tautanZoom);
            $this->modalPublikasi = true;
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());
        }
    }

    public function tutupModalPublikasi(): void
    {
        $this->modalPublikasi = false;
    }

    /** Mode penetapan awal (dari modal konfirmasi): simpan ruang & tautan Zoom lalu publikasikan undangan. */
    public function publikasikan(BaafScheduleService $service): void
    {
        if ($this->detailId === null) {
            return;
        }

        $this->resetErrorBag();
        $this->pesanGalat = null;
        $this->modalPublikasi = false;

        if ($this->isSimulation()) {
            if ($this->validSimulatedVenue()) {
                $this->simulasi = 'dipublikasikan';
                $this->finish('Jadwal TAIF-1 dipublikasikan. Undangan dikirim ke mahasiswa, pembimbing, dan penguji.');
            }

            return;
        }

        try {
            $item = $service->publish($this->user(), $this->detailId, $this->ruangId, $this->tautanZoom);
            $this->finish("Jadwal {$item->groupCode} dipublikasikan. Undangan dikirim ke mahasiswa, pembimbing, dan penguji.");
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

    /** Mode perbarui: periksa ruang & tautan baru lalu buka modal "Perbarui ruang & tautan?". */
    public function bukaModalPerbarui(BaafScheduleService $service): void
    {
        if ($this->detailId === null) {
            return;
        }

        $this->resetErrorBag();
        $this->pesanGalat = null;

        if ($this->isSimulation()) {
            if ($this->validSimulatedVenue()) {
                $this->modalPerbarui = true;
            }

            return;
        }

        try {
            $item = $this->loadDetail($service, $this->detailId);
            [$room, $url] = $service->validateVenue($this->ruangId, $this->tautanZoom);
            $service->assertChanged($item, $room->id, $url);
            $this->modalPerbarui = true;
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());
        }
    }

    public function tutupModalPerbarui(): void
    {
        $this->modalPerbarui = false;
        $this->resetErrorBag('alasan');
    }

    public function simpanPerubahan(BaafScheduleService $service): void
    {
        if ($this->detailId === null) {
            return;
        }

        if (trim($this->alasan) === '') {
            $this->addError('alasan', 'Alasan perubahan wajib diisi.');

            return;
        }

        if ($this->isSimulation()) {
            if ($this->validSimulatedVenue()) {
                $this->modalPerbarui = false;
                $this->finish('Ruang & tautan Zoom TAIF-1 diperbarui. Mahasiswa, dosen, dan Koordinator TA menerima notifikasi.');
            }

            return;
        }

        try {
            $item = $service->updateVenue($this->user(), $this->detailId, $this->ruangId, $this->tautanZoom, $this->alasan);
            $this->modalPerbarui = false;
            $this->finish("Ruang & tautan Zoom {$item->groupCode} diperbarui. Mahasiswa, dosen, dan Koordinator TA menerima notifikasi.");
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());
            if (! $e->validator->errors()->has('alasan')) {
                $this->modalPerbarui = false;
            }
        } catch (RuleViolationException $e) {
            $this->modalPerbarui = false;
            $this->pesanGalat = $e->getMessage();
        } catch (NotAuthorizedException $e) {
            abort(403, $e->getMessage());
        } catch (ResourceNotFoundException) {
            abort(404);
        }
    }

    public function render(BaafScheduleService $service): View
    {
        $user = $this->user();

        if ($this->isSimulation()) {
            $sample = $service->sample($this->simulasi, $this->tab) ?? ['queue' => [], 'published' => []];
            $queue = $sample['queue'];
            $published = $sample['published'];
            $counts = CoordinatorScheduleService::countsByTab($queue);
        } else {
            try {
                $queueAll = $service->queue($user);
                $published = $service->published($user, $this->tab);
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

        $rooms = $this->rooms($service);
        $selectedRoom = $this->roomById($rooms, $this->ruangId);

        return view('modul2-scheduling::livewire.baaf-scheduling-page', [
            'tabs' => CoordinatorScheduleService::TABS,
            'tabName' => CoordinatorScheduleService::TABS[$this->tab],
            'counts' => $counts,
            'queue' => $queue,
            'published' => $published,
            'detail' => $detail,
            'rooms' => $rooms,
            'selectedRoomName' => $selectedRoom?->name,
        ]);
    }

    private function isSimulation(): bool
    {
        return $this->simulasi !== ''
            && app()->environment(['local', 'testing'])
            && in_array($this->simulasi, BaafScheduleService::SIM_SCENARIOS, true);
    }

    private function applySimulation(BaafScheduleService $service): void
    {
        $this->detailId = null;

        if (in_array($this->simulasi, ['detail', 'tinjau', 'perbarui'], true)) {
            $item = $this->findSample($service, -1);
            if ($item !== null) {
                $this->detailId = $item->submissionId;
                $this->fillForm($item);
            }
        }

        if ($this->simulasi === 'perbarui') {
            [$room, $url, $reason] = BaafScheduleService::SAMPLE_UPDATE;
            $this->ruangId = (string) BaafScheduleService::sampleRoomId($room);
            $this->tautanZoom = $url;
            $this->alasan = $reason;
            $this->modalPerbarui = true;
        }
    }

    private function findSample(BaafScheduleService $service, int $id): ?CoordinatorScheduleItem
    {
        $sample = $service->sample($this->simulasi, $this->tab) ?? ['queue' => [], 'published' => []];
        foreach ([...$sample['queue'], ...$sample['published']] as $item) {
            if ($item->submissionId === $id) {
                return $item;
            }
        }

        return null;
    }

    private function loadDetail(BaafScheduleService $service, int $submissionId): CoordinatorScheduleItem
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
        if ($item->isSimulated() && ! $item->isPublished()) {
            // Formulir contoh Figma B16–B18: GD421 + tautan Zoom per tahap.
            $this->ruangId = (string) BaafScheduleService::sampleRoomId('GD421');
            $this->tautanZoom = BaafScheduleService::SAMPLE_URLS[$item->tab];

            return;
        }

        $this->ruangId = $item->roomId !== null ? (string) $item->roomId : '';
        $this->tautanZoom = $item->meetingUrl ?? '';
    }

    /** Validasi isian simulasi terhadap master ruangan contoh (tanpa basis data). */
    private function validSimulatedVenue(): bool
    {
        $errors = [];
        if ($this->roomById(BaafScheduleService::sampleRooms(), $this->ruangId) === null) {
            $errors['ruangId'] = 'Ruang wajib dipilih dari master Ruangan.';
        }
        if (($urlError = BaafScheduleService::urlError($this->tautanZoom)) !== null) {
            $errors['tautanZoom'] = $urlError;
        }

        foreach ($errors as $field => $message) {
            $this->addError($field, $message);
        }

        return $errors === [];
    }

    /** @return list<RoomData> */
    private function rooms(BaafScheduleService $service): array
    {
        return $this->isSimulation() ? BaafScheduleService::sampleRooms() : $service->activeRooms();
    }

    /** @param  list<RoomData>  $rooms */
    private function roomById(array $rooms, string $id): ?RoomData
    {
        foreach ($rooms as $room) {
            if ((string) $room->id === trim($id)) {
                return $room;
            }
        }

        return null;
    }

    private function finish(string $message): void
    {
        $this->kembaliKeDaftar();
        $this->pesanSukses = $message;
    }

    private function resetDetailState(): void
    {
        $this->modalPerbarui = false;
        $this->modalPublikasi = false;
        $this->alasan = '';
        $this->pesanGalat = null;
        $this->ruangId = '';
        $this->tautanZoom = '';
        $this->resetErrorBag();
    }

    private function user(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
