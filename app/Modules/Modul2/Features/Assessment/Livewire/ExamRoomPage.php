<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Livewire;

use App\Contracts\Modul1\Common\ContractException;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Files\FileAccessService;
use App\Contracts\Modul1\Files\FileRule;
use App\Contracts\Modul1\Files\FileStorageService;
use App\Contracts\Modul1\Files\FileStoreRequest;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul2\Features\Assessment\Services\AttendanceSheetService;
use App\Modules\Modul2\Features\Assessment\Services\ExamRoomWorkspace;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Ruang Ujian dosen untuk satu jadwal. Tab Daftar hadir (F08.2): Ketua Sidang mengunduh templat lalu
 * mengunggah pindaian; dosen lain melihat kiriman terbaru. Tab lain diisi fitur M08 berikutnya.
 */
final class ExamRoomPage extends Component
{
    use WithFileUploads;

    private const TABS = ['ringkasan', 'berkas', 'daftar-hadir', 'pelaksanaan', 'keputusan', 'revisi'];

    public int $scheduleId;

    #[Url(as: 'tab', except: 'daftar-hadir')]
    public string $tab = 'daftar-hadir';

    /** @var TemporaryUploadedFile|null */
    public $berkas = null;

    public bool $berkasContoh = false;

    public bool $tampilkanKonfirmasi = false;

    public ?string $galat = null;

    public ?string $berhasil = null;

    public function mount(int $scheduleId, ExamRoomWorkspace $workspace): void
    {
        $this->scheduleId = $scheduleId;
        $this->room($workspace);

        if (! in_array($this->tab, self::TABS, true)) {
            $this->tab = 'daftar-hadir';
        }

        $scenario = request()->query('demo');

        if ($scenario === 'reset' && $this->demoAllowed() && $this->role($workspace) === 'supervisor_1') {
            $workspace->resetAttendance($this->scheduleId);
        }
    }

    public function pilihTab(string $tab): void
    {
        $this->tab = in_array($tab, self::TABS, true) ? $tab : 'daftar-hadir';
        $this->batalKonfirmasi();
    }

    public function updatedBerkas(): void
    {
        $this->berkasContoh = false;
        $this->galat = null;
        $this->berhasil = null;
        $this->validateOnly('berkas');
        $this->tampilkanKonfirmasi = true;
    }

    public function gunakanBerkasContoh(ExamRoomWorkspace $workspace): void
    {
        abort_unless($this->demoAllowed(), 403);
        $this->ketuaSidang($workspace);

        $this->reset('berkas');
        $this->resetValidation('berkas');
        $this->galat = null;
        $this->berhasil = null;
        $this->berkasContoh = true;
        $this->tampilkanKonfirmasi = true;
    }

    public function batalKonfirmasi(): void
    {
        $this->tampilkanKonfirmasi = false;
        $this->berkasContoh = false;
        $this->reset('berkas');
    }

    public function kirim(ExamRoomWorkspace $workspace, AttendanceSheetService $service, FileStorageService $files, GroupAccessGate $gate): void
    {
        $this->galat = null;
        $this->berhasil = null;
        $room = $this->ketuaSidang($workspace);
        $this->validate();

        $latest = $workspace->latestAttendanceData($this->scheduleId);

        // Uji aturan lebih dulu agar berkas tidak tersimpan bila sidang sudah ditutup.
        try {
            $service->upload($latest, 0, (int) auth()->id(), $room['closed']);
        } catch (RuleViolationException $e) {
            $this->galat = $e->reasons[0]->message ?? $e->getMessage();
            $this->tampilkanKonfirmasi = false;

            return;
        }

        $upload = $this->berkasContoh
            ? $this->sampleFile("Daftar_Hadir_{$room['stageShort']}_{$gate->summary($room['groupId'])->officialCode}_terisi.pdf")
            : $this->berkas;

        $metadata = $files->store($upload, new FileStoreRequest(
            uploadedBy: (int) auth()->id(),
            kind: 'daftar_hadir',
            rule: new FileRule(['pdf', 'jpg', 'jpeg', 'png'], 10),
            groupId: $room['groupId'],
            stageId: $room['stageId'],
        ));

        $sheet = $service->upload($latest, $metadata->id, (int) auth()->id(), false);
        $workspace->saveAttendance($this->scheduleId, $sheet);

        $this->tampilkanKonfirmasi = false;
        $this->reset('berkas', 'berkasContoh');
        $this->berhasil = 'Daftar hadir terkirim.';
    }

    /** Pratinjau berkas lewat URL bertanda tangan (hak akses dicek FileAccessService). */
    public function pratinjau(int $fileId, FileAccessService $files, ExamRoomWorkspace $workspace): void
    {
        $this->room($workspace);
        $this->galat = null;

        try {
            $this->redirect($files->previewUrl($fileId, (int) auth()->id())->url);
        } catch (ContractException $e) {
            $this->galat = $e->httpStatus() === 404 ? 'Berkas tidak ditemukan.' : 'Anda tidak berhak membuka berkas ini.';
        }
    }

    public function render(ExamRoomWorkspace $workspace, GroupAccessGate $gate): View
    {
        $room = $this->room($workspace);
        $role = (string) $this->role($workspace);
        $attendance = $workspace->latestAttendance($this->scheduleId);
        $revision = $workspace->revisionStatus($this->scheduleId);
        $group = $gate->summary($room['groupId']);

        $terkirim = $attendance !== null;
        $keputusan = $room['closed'];

        $tahapAnda = match (true) {
            ! $terkirim => 'Daftar hadir',
            ! $keputusan => 'Pelaksanaan & masukan',
            $revision === null || $revision !== 'completed' => 'Revisi',
            default => 'Selesai',
        };

        // Status tab: selesai | berjalan | belum
        $status = [
            'ringkasan' => 'selesai',
            'berkas' => 'selesai',
            'daftar-hadir' => $terkirim ? 'selesai' : 'berjalan',
            'pelaksanaan' => match (true) {
                $keputusan => 'selesai',
                $terkirim => 'berjalan',
                default => 'belum',
            },
            'keputusan' => $keputusan ? 'selesai' : 'belum',
            'revisi' => match ($revision) {
                'completed' => 'selesai',
                null => 'belum',
                default => 'berjalan',
            },
        ];

        return view('modul2-assessment::livewire.exam-room-page', [
            'room' => $room,
            'group' => $group,
            'role' => $role,
            'roleLabel' => ExamRoomWorkspace::ROLE_LABELS[$role],
            'isKetua' => $role === 'supervisor_1',
            'ketuaName' => $workspace->lecturerName($room['groupId'], 'supervisor_1'),
            'stages' => $workspace->stages($room['groupId']),
            'attendance' => $attendance,
            'tahapAnda' => $tahapAnda,
            'status' => $status,
            'demo' => $this->demoAllowed(),
            'namaBerkas' => $this->berkasContoh ? 'berkas-contoh' : $this->berkas?->getClientOriginalName(),
        ]);
    }

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        return [
            'berkas' => $this->berkasContoh ? ['nullable'] : ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ];
    }

    /** @return array<string, string> */
    protected function messages(): array
    {
        return [
            'berkas.required' => 'Berkas daftar hadir wajib diunggah.',
            'berkas.mimes' => 'Daftar hadir harus berformat PDF, JPG, atau PNG.',
            'berkas.max' => 'Ukuran berkas daftar hadir maksimal 10 MB.',
        ];
    }

    /**
     * Konteks jadwal untuk dosen kelompok; 404 bila jadwal tidak ada, 403 bila bukan dosen kelompok.
     *
     * @return array{scheduleId: int, groupId: int, stageId: int, stageName: string, stageShort: string, examDate: string, closed: bool}
     */
    private function room(ExamRoomWorkspace $workspace): array
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->account_type === AccountType::Lecturer, 403);

        $room = $workspace->context($this->scheduleId) ?? abort(404, 'Jadwal tidak ditemukan.');
        abort_if($workspace->roleOf($room['groupId'], $user->id) === null, 403, 'Anda bukan dosen penilai kelompok ini.');

        return $room;
    }

    private function role(ExamRoomWorkspace $workspace): ?string
    {
        return $workspace->roleOf($this->room($workspace)['groupId'], (int) auth()->id());
    }

    /** Hanya Ketua Sidang (Pembimbing 1) yang boleh mengunggah daftar hadir. */
    private function ketuaSidang(ExamRoomWorkspace $workspace): array
    {
        $room = $this->room($workspace);
        abort_unless($workspace->roleOf($room['groupId'], (int) auth()->id()) === 'supervisor_1', 403, 'Hanya Ketua Sidang yang dapat mengunggah daftar hadir.');

        return $room;
    }

    private function demoAllowed(): bool
    {
        return app()->environment('local', 'testing');
    }

    private function sampleFile(string $name): UploadedFile
    {
        abort_unless($this->demoAllowed(), 403);

        $path = (string) tempnam(sys_get_temp_dir(), 'hdr');
        file_put_contents($path, "%PDF-1.4\n%%EOF");

        return new UploadedFile($path, $name, 'application/pdf', null, true);
    }
}
