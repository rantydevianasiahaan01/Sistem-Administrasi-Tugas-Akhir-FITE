<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Livewire;

use App\Contracts\Modul1\Common\ContractException;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Files\FileAccessService;
use App\Models\User;
use App\Modules\Modul2\Features\Assessment\Services\OnlineSessionService;
use App\Modules\Modul2\Features\Assessment\Services\OnlineSessionWorkspace;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Halaman Daftar Hadir BAAF: kiriman daftar hadir setiap jadwal terbit (read-only). Untuk jadwal yang memiliki tautan Zoom,
 * BAAF juga menyimpan tautan rekaman (F08.10). Tautan Zoom dikelola pada "Ruang & Tautan Zoom" (F07.2), di sini hanya tampil.
 * Figma: M08 › 121:2260 (daftar hadir & pelaksanaan daring). Halaman ini tidak punya menu sendiri di sidebar.
 */
final class AttendanceOverviewPage extends Component
{
    /** Jadwal yang tautan rekamannya sedang diubah. */
    public ?int $sasaran = null;

    public string $tautanRekaman = '';

    public ?string $berhasil = null;

    public ?string $galat = null;

    public function mount(): void
    {
        $this->baaf();
    }

    public function pratinjau(int $fileId, FileAccessService $files): void
    {
        $this->baaf();
        $this->galat = null;

        try {
            $this->redirect($files->previewUrl($fileId, (int) auth()->id())->url);
        } catch (ContractException $e) {
            $this->galat = $e->httpStatus() === 404 ? 'Berkas tidak ditemukan.' : 'Anda tidak berhak membuka berkas ini.';
        }
    }

    public function ubahRekaman(int $jadwal, OnlineSessionWorkspace $workspace): void
    {
        $this->baaf();
        $schedule = $workspace->find($jadwal) ?? abort(404);
        $this->reset('berhasil', 'galat');
        $this->resetValidation();

        $this->sasaran = $jadwal;
        $this->tautanRekaman = (string) $schedule['recordingUrl'];
    }

    public function batal(): void
    {
        $this->reset('sasaran', 'tautanRekaman', 'galat');
        $this->resetValidation();
    }

    public function simpanRekaman(OnlineSessionWorkspace $workspace, OnlineSessionService $rules): void
    {
        $user = $this->baaf();
        abort_if($this->sasaran === null, 422);
        $schedule = $workspace->find($this->sasaran) ?? abort(404);
        $this->reset('berhasil', 'galat');
        $this->resetValidation();

        try {
            $recording = $rules->prepareRecording($schedule['isOnline'], $schedule['examHeld'], $this->tautanRekaman);
        } catch (ValidationException $e) {
            $this->addError('tautanRekaman', (string) collect($e->errors())->flatten()->first());

            return;
        } catch (RuleViolationException $e) {
            $this->galat = collect($e->reasons)->map(fn ($reason): string => $reason->message)->implode(' ');

            return;
        }

        $workspace->saveRecording($schedule, $recording, $user->id);

        $this->berhasil = $recording === null
            ? "Tautan rekaman {$schedule['stageName']} · {$schedule['groupCode']} dikosongkan."
            : "Tautan rekaman {$schedule['stageName']} · {$schedule['groupCode']} tersimpan. Mahasiswa, pembimbing, dan penguji diberi tahu.";
        $this->reset('sasaran', 'tautanRekaman');
    }

    public function render(OnlineSessionWorkspace $workspace): View
    {
        $this->baaf();

        return view('modul2-assessment::livewire.attendance-overview-page', [
            'schedules' => $workspace->schedules(),
            'batas' => OnlineSessionWorkspace::LIST_LIMIT,
        ]);
    }

    /** Hanya BAAF aktif. */
    private function baaf(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->isBaaf() && $user->is_active, 403, 'Halaman ini untuk BAAF.');

        return $user;
    }
}
