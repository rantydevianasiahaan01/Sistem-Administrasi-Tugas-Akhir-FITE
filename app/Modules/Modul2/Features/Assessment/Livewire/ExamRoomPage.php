<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Livewire;

use App\Contracts\Modul1\Common\ContractException;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Fakes\SampleData;
use App\Contracts\Modul1\Files\FileAccessService;
use App\Contracts\Modul1\Files\FileRule;
use App\Contracts\Modul1\Files\FileStorageService;
use App\Contracts\Modul1\Files\FileStoreRequest;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul2\Features\Assessment\Data\AssessmentDecision;
use App\Modules\Modul2\Features\Assessment\Data\AssessmentOutcome;
use App\Modules\Modul2\Features\Assessment\Data\FeedbackSheet;
use App\Modules\Modul2\Features\Assessment\Data\MinutesConfirmerRole;
use App\Modules\Modul2\Features\Assessment\Data\ScoreLockStatus;
use App\Modules\Modul2\Features\Assessment\Services\AssessmentMinutesService;
use App\Modules\Modul2\Features\Assessment\Services\AttendanceSheetService;
use App\Modules\Modul2\Features\Assessment\Services\ExamDefenseFilesService;
use App\Modules\Modul2\Features\Assessment\Services\ExamRoomWorkspace;
use App\Modules\Modul2\Features\Assessment\Services\ExamScoreWorkspace;
use App\Modules\Modul2\Features\Assessment\Services\FeedbackSheetService;
use App\Modules\Modul2\Features\Assessment\Services\OnlineSessionWorkspace;
use App\Modules\Modul2\Features\Assessment\Services\ScoreRecapWorkspace;
use App\Modules\Modul2\Features\Revisions\Models\Revision;
use App\Modules\Modul2\Features\Revisions\Services\RevisionListService;
use App\Modules\Modul2\Features\Revisions\Services\RevisionWorkspace;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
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

    public int $scheduleId = 0;

    public ?int $groupId = null;

    #[Url(as: 'tab', except: 'daftar-hadir')]
    public string $tab = 'daftar-hadir';

    #[Url(as: 'simulasi', except: '')]
    public string $simulasi = '';

    public ?string $pratinjauBerkasSidangKey = null;

    public ?string $pratinjauBerkasSidangUrl = null;

    public ?string $pratinjauBerkasSidangWaktu = null;

    /** @var TemporaryUploadedFile|null */
    public $berkas = null;

    public bool $berkasContoh = false;

    public bool $tampilkanKonfirmasi = false;

    /** @var TemporaryUploadedFile|null */
    public $berkasFeedback = null;

    public bool $feedbackContoh = false;

    public bool $konfirmasiFeedback = false;

    /** @var TemporaryUploadedFile|null */
    public $berkasBa = null;

    public bool $baContoh = false;

    public bool $konfirmasiBa = false;

    /** Nilai AssessmentOutcome yang dipilih Ketua Sidang sesuai berita acara. */
    public string $hasil = 'passed_with_revision';

    /** Nilai rubrik penguji: [id mahasiswa][id butir] => angka 0–100 (F08.4/F08.8). @var array<int|string, array<int|string, mixed>> */
    public array $nilai = [];

    /** Fakta (bukti pengamatan) rubrik: [id mahasiswa][id butir] => teks. @var array<int|string, array<int|string, mixed>> */
    public array $fakta = [];

    public ?string $galatNilai = null;

    public ?string $galat = null;

    public ?string $berhasil = null;

    public function mount(
        ?int $scheduleId = null,
        ?int $groupId = null,
        ?ExamRoomWorkspace $workspace = null,
        ?ExamScoreWorkspace $scores = null,
        ?ExamDefenseFilesService $defenseFiles = null,
    ): void {
        $workspace ??= app(ExamRoomWorkspace::class);
        $scores ??= app(ExamScoreWorkspace::class);
        $defenseFiles ??= app(ExamDefenseFilesService::class);

        if ($scheduleId !== null) {
            $this->scheduleId = $scheduleId;
        }
        if ($groupId !== null) {
            $this->groupId = $groupId;
        }

        $room = $this->room($workspace);
        if ($this->scheduleId <= 0 && $room['scheduleId'] > 0) {
            $this->scheduleId = $room['scheduleId'];
        }
        if ($this->groupId === null) {
            $this->groupId = $room['groupId'];
        }

        $sim = $this->activeSimulasi();
        if (request()->query('tab') === null && ($sim !== '' || $room['scheduleId'] <= 0)) {
            $this->tab = 'berkas';
        } elseif (! in_array($this->tab, self::TABS, true)) {
            $this->tab = 'daftar-hadir';
        }

        $scenario = request()->query('demo');

        if ($scenario === 'reset' && $this->demoAllowed()) {
            $defenseFiles->resetPreviews($room['groupId'], $room['stageId'], (int) auth()->id());

            if ($this->scheduleId > 0 && config('modul1.contracts') !== 'fake') {
                if ($this->role($workspace) === 'supervisor_1') {
                    $workspace->resetAttendance($this->scheduleId);
                    $workspace->resetMinutes($this->scheduleId);
                }
                $workspace->resetFeedback($this->scheduleId, (int) auth()->id());
                $scores->reset($this->scheduleId, (int) auth()->id());
            }
        }

        // Draf (AC-F08.4-04) dan nilai yang kuncinya dibuka Koordinator (F08.9) diisi kembali agar penilai tinggal melanjutkan lalu mengirim.
        if ($this->scheduleId > 0 && config('modul1.contracts') !== 'fake') {
            foreach ($scores->sheets($this->scheduleId, (int) auth()->id()) as $byStudent) {
                foreach ($byStudent as $studentId => $sheet) {
                    if (! in_array($sheet['status'], [ScoreLockStatus::Unlocked, ScoreLockStatus::Draft], true)) {
                        continue;
                    }

                    foreach ($sheet['items'] as $componentId => $item) {
                        $this->nilai[$studentId][$componentId] = $item['score'];
                        $this->fakta[$studentId][$componentId] = $item['evidence'] ?? '';
                    }
                }
            }
        }
    }

    public function pilihTab(string $tab): void
    {
        $this->tab = in_array($tab, self::TABS, true) ? $tab : 'daftar-hadir';
        $this->batalKonfirmasi();
        $this->batalKonfirmasiFeedback();
        $this->batalKonfirmasiBa();
        $this->tutupPratinjauBerkasSidang();
    }

    /**
     * F08.1 / F06: Membuka modal pratinjau berkas sidang (read-only), menandai berkas telah dipratinjau,
     * dan mencatat aksi pratinjau pada audit trail.
     */
    public function bukaPratinjauBerkasSidang(
        string $fileKey,
        ExamRoomWorkspace $workspace,
        GroupAccessGate $gate,
        ExamDefenseFilesService $defenseFiles,
    ): void {
        $room = $this->room($workspace);
        $role = (string) $workspace->roleOf($room['groupId'], (int) auth()->id());
        $sim = $this->activeSimulasi();

        if (! $defenseFiles->hasSubmission($room['groupId'], $room['stageId'], $room['submissionStatus'], $sim)) {
            $this->galat = 'Berkas sidang belum tersedia karena mahasiswa belum mengajukan.';

            return;
        }

        if (! $defenseFiles->scheduleOpen($room['scheduleStatus'], $sim)) {
            $this->galat = 'Berkas sidang belum dapat dibuka sebelum jadwal sidang diterbitkan BAAF.';

            return;
        }

        $group = $gate->summary($room['groupId']);
        $result = $defenseFiles->recordPreview(
            group: $group,
            stageId: $room['stageId'],
            stageName: $room['stageName'],
            scheduleId: $room['scheduleId'] > 0 ? $room['scheduleId'] : null,
            userId: (int) auth()->id(),
            userName: (string) auth()->user()?->name,
            role: $role,
            roleLabel: ExamRoomWorkspace::ROLE_LABELS[$role],
            fileKey: $fileKey,
        );

        if ($result === null) {
            $this->galat = 'Berkas sidang tidak ditemukan atau belum diunggah di Modul 1.';

            return;
        }

        $this->galat = null;
        $this->pratinjauBerkasSidangKey = $result['file']->key;
        $this->pratinjauBerkasSidangUrl = $result['signedUrl'];
        $this->pratinjauBerkasSidangWaktu = $result['previewedAtWib'];
    }

    public function tutupPratinjauBerkasSidang(): void
    {
        $this->pratinjauBerkasSidangKey = null;
        $this->pratinjauBerkasSidangUrl = null;
        $this->pratinjauBerkasSidangWaktu = null;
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
        $this->validateOnly('berkas');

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

    public function updatedBerkasFeedback(): void
    {
        $this->feedbackContoh = false;
        $this->galat = null;
        $this->berhasil = null;
        $this->validateOnly('berkasFeedback');
        $this->konfirmasiFeedback = true;
    }

    public function gunakanFeedbackContoh(): void
    {
        abort_unless($this->demoAllowed(), 403);

        $this->reset('berkasFeedback');
        $this->resetValidation('berkasFeedback');
        $this->galat = null;
        $this->berhasil = null;
        $this->feedbackContoh = true;
        $this->konfirmasiFeedback = true;
    }

    public function batalKonfirmasiFeedback(): void
    {
        $this->konfirmasiFeedback = false;
        $this->feedbackContoh = false;
        $this->reset('berkasFeedback');
    }

    /** F08.3: dosen mengirim lembar feedback miliknya; unggah ulang membentuk versi baru. */
    public function kirimFeedback(ExamRoomWorkspace $workspace, FeedbackSheetService $service, FileStorageService $files, GroupAccessGate $gate): void
    {
        $this->galat = null;
        $this->berhasil = null;
        $room = $this->room($workspace);
        $role = (string) $workspace->roleOf($room['groupId'], (int) auth()->id());
        $this->validateOnly('berkasFeedback');

        if ($workspace->latestAttendance($this->scheduleId) === null) {
            $this->galat = 'Lembar feedback dibuka setelah Ketua Sidang mengunggah daftar hadir.';
            $this->konfirmasiFeedback = false;

            return;
        }

        if ($room['closed']) {
            $this->galat = 'Lembar feedback tidak dapat dikirim karena sidang sudah ditutup.';
            $this->konfirmasiFeedback = false;

            return;
        }

        $upload = $this->feedbackContoh
            ? $this->sampleFile($this->namaFeedbackContoh($role, $room['stageShort'], $gate->summary($room['groupId'])->officialCode), 'application/pdf')
            : $this->berkasFeedback;

        $metadata = $files->store($upload, new FileStoreRequest(
            uploadedBy: (int) auth()->id(),
            kind: 'feedback',
            rule: new FileRule(['pdf', 'docx'], 10),
            groupId: $room['groupId'],
            stageId: $room['stageId'],
        ));

        $latest = $workspace->latestFeedbackData($this->scheduleId, (int) auth()->id());
        $sheet = $service->submit($latest, (int) auth()->id(), $role, null, $metadata->id);
        $workspace->saveFeedback($this->scheduleId, $room['groupId'], $sheet);

        $this->konfirmasiFeedback = false;
        $this->reset('berkasFeedback', 'feedbackContoh');
        $this->berhasil = 'Lembar feedback terkirim.';
    }

    public function updatedBerkasBa(): void
    {
        $this->baContoh = false;
        $this->galat = null;
        $this->berhasil = null;
        $this->validateOnly('berkasBa');
        $this->konfirmasiBa = true;
    }

    public function gunakanBaContoh(ExamRoomWorkspace $workspace): void
    {
        abort_unless($this->demoAllowed(), 403);
        $this->ketuaSidang($workspace);

        $this->reset('berkasBa');
        $this->resetValidation('berkasBa');
        $this->galat = null;
        $this->berhasil = null;
        $this->baContoh = true;
        $this->konfirmasiBa = true;
    }

    public function batalKonfirmasiBa(): void
    {
        $this->konfirmasiBa = false;
        $this->baContoh = false;
        $this->reset('berkasBa');
    }

    /** F08.6: Ketua Sidang mengirim berita acara dan memilih hasil; unggah ulang membentuk versi baru. */
    public function kirimBa(ExamRoomWorkspace $workspace, AssessmentMinutesService $service, FileStorageService $files, GroupAccessGate $gate): void
    {
        $this->galat = null;
        $this->berhasil = null;
        $room = $this->ketuaSidang($workspace);
        $this->validateOnly('berkasBa');
        $this->validateOnly('hasil');

        $syarat = $this->syaratBeritaAcara($workspace, $room);

        if ($syarat !== null) {
            $this->galat = $syarat;
            $this->konfirmasiBa = false;

            return;
        }

        $latest = $workspace->latestMinutes($this->scheduleId);
        $number = $workspace->minutesNumber($room['groupId'], $this->scheduleId, $room['stageName'], $room['stageShort']);
        $outcome = AssessmentOutcome::from($this->hasil);
        $pending = $workspace->pendingAssessorRoles($room['stageName'], $this->scheduleId);

        // Uji aturan lebih dulu agar berkas tidak tersimpan bila berita acara tidak dapat dikirim.
        try {
            $service->submit($workspace->decision($this->scheduleId), $latest['record'] ?? null, $number, $outcome, 0, $pending, (int) auth()->id());
        } catch (RuleViolationException $e) {
            $this->galat = $e->reasons[0]->message ?? $e->getMessage();
            $this->konfirmasiBa = false;

            return;
        }

        $upload = $this->baContoh
            ? $this->sampleFile($this->namaBaContoh($room['stageShort'], $gate->summary($room['groupId'])->officialCode), 'application/pdf')
            : $this->berkasBa;

        $metadata = $files->store($upload, new FileStoreRequest(
            uploadedBy: (int) auth()->id(),
            kind: 'berita_acara',
            rule: new FileRule(['pdf', 'jpg', 'jpeg', 'png'], 10),
            groupId: $room['groupId'],
            stageId: $room['stageId'],
        ));

        $minutes = $service->submit($workspace->decision($this->scheduleId), $latest['record'] ?? null, $number, $outcome, $metadata->id, $pending, (int) auth()->id());
        $workspace->saveMinutes($this->scheduleId, $minutes);

        $this->konfirmasiBa = false;
        $this->reset('berkasBa', 'baContoh');
        $this->berhasil = 'Berita acara terkirim. Menunggu konfirmasi dosen lain.';
    }

    /** F08.6: Pembimbing 2 dan penguji mengonfirmasi berita acara terbaru; konfirmasi terakhir menetapkan keputusan. */
    public function konfirmasiBeritaAcara(ExamRoomWorkspace $workspace, AssessmentMinutesService $service, RevisionWorkspace $revisions, RevisionListService $revisionRules, NotificationService $notifications): void
    {
        $this->galat = null;
        $this->berhasil = null;
        $room = $this->room($workspace);
        $role = (string) $workspace->roleOf($room['groupId'], (int) auth()->id());
        $confirmerRole = MinutesConfirmerRole::tryFrom($role);
        abort_if($confirmerRole === null, 403, 'Ketua Sidang mengirim berita acara, bukan mengonfirmasinya.');

        $latest = $workspace->latestMinutes($this->scheduleId);

        if ($latest === null) {
            $this->galat = 'Berita acara belum dikirim oleh Ketua Sidang.';

            return;
        }

        try {
            $outcome = $service->confirm(
                $workspace->decision($this->scheduleId),
                $latest['record'],
                $latest['confirmations'],
                (int) auth()->id(),
                $confirmerRole,
            );
        } catch (RuleViolationException $e) {
            $this->galat = $e->reasons[0]->message ?? $e->getMessage();

            return;
        }

        $revision = DB::transaction(function () use ($workspace, $latest, $outcome, $revisions, $revisionRules, $room): ?Revision {
            $result = $workspace->saveConfirmation($this->scheduleId, $latest['id'], $outcome->confirmation, $outcome->decision);

            return $result === null ? null : $revisions->openFromDecision($result, $outcome->decision, $room['groupId'], $revisionRules);
        });

        if ($outcome->decision !== null) {
            $this->beritahuKeputusan($notifications, $room['groupId'], $outcome->decision, $revision);
        }

        $this->berhasil = $outcome->isComplete()
            ? 'Berita acara dikonfirmasi lengkap. Keputusan: '.$outcome->decision->outcome->label().'.'.($revision !== null ? ' Revisi mahasiswa dibuka.' : '')
            : 'Konfirmasi tercatat. Menunggu dosen lain.';
    }

    /** Mahasiswa menerima hasil sidang; bila revisi dibuka, Ketua Sidang diingatkan menetapkan tenggat. */
    private function beritahuKeputusan(NotificationService $notifications, int $groupId, AssessmentDecision $decision, ?Revision $revision): void
    {
        $notifications->notifyGroup($groupId, [GroupRole::Member], new NotificationData(
            type: $revision !== null ? 'revision_opened' : 'assessment_decided',
            title: $revision !== null ? 'Revisi dibuka' : 'Hasil sidang tersedia',
            body: $revision !== null
                ? 'Hasil sidang: '.$decision->outcome->label().'. Unggah revisi dan tanggapan atas lembar masukan dosen.'
                : 'Hasil sidang: '.$decision->outcome->label().'.',
            routeName: $revision !== null ? 'm2.revisions.index' : 'm1.dashboard',
            groupId: $groupId,
            dedupeKey: "assessment-decision-{$this->scheduleId}",
        ));

        if ($revision !== null) {
            $notifications->notifyGroup($groupId, [GroupRole::PrimarySupervisor], new NotificationData(
                type: 'revision_due_date_needed',
                title: 'Tetapkan tenggat revisi',
                body: 'Revisi kelompok dibuka. Tetapkan tenggat revisi pada halaman Persetujuan Revisi.',
                routeName: 'm2.revisions.approvals',
                groupId: $groupId,
                dedupeKey: "revision-due-needed-{$revision->id}",
            ));
        }
    }

    /**
     * Syarat Ketua Sidang boleh mengirim berita acara: daftar hadir dan keempat lembar feedback sudah terkirim.
     *
     * @param  array{groupId: int, stageName: string}  $room
     */
    private function syaratBeritaAcara(ExamRoomWorkspace $workspace, array $room): ?string
    {
        if ($workspace->latestAttendance($this->scheduleId) === null) {
            return 'Berita acara dikirim setelah daftar hadir terkirim.';
        }

        $belum = array_filter($workspace->feedbackOverview($room['groupId'], $this->scheduleId), fn (array $row): bool => $row['record'] === null);

        if ($belum !== []) {
            return 'Berita acara dikirim setelah seluruh lembar feedback dosen terkirim (menunggu: '.implode(', ', array_column($belum, 'label')).').';
        }

        $nilaiBelum = $workspace->pendingAssessorRoles($room['stageName'], $this->scheduleId);

        if ($nilaiBelum !== []) {
            return 'Berita acara dikirim setelah seluruh nilai dosen terkunci (menunggu: '.implode(', ', array_map(fn (string $role): string => ExamRoomWorkspace::FEEDBACK_LABELS[$role], $nilaiBelum)).').';
        }

        return null;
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

    /** Kirim dan kunci nilai rubrik seluruh mahasiswa kelompok (F08.4/F08.8). */
    public function kirimNilai(ExamRoomWorkspace $workspace, ExamScoreWorkspace $scores): void
    {
        $this->galatNilai = null;
        $this->berhasil = null;
        $room = $this->room($workspace);
        $role = (string) $this->role($workspace);
        $bagian = $scores->sections($room, $role);
        abort_if($bagian === [], 403, 'Anda tidak menilai rubrik pada tahap ini.');

        try {
            $scores->submit($room, $bagian, $role, (int) auth()->id(), $scores->students($room['groupId']), $this->nilai, $this->fakta);
        } catch (RuleViolationException $e) {
            $this->galatNilai = collect($e->reasons)->map(fn ($reason): string => $reason->message)->implode(' ');

            return;
        }

        $this->resetValidation();
        $this->berhasil = 'Nilai dan fakta terkirim dan terkunci.';
    }

    /** Simpan isian rubrik sebagai draf tanpa mengirim dan mengunci (AC-F08.4-04). */
    public function simpanDraf(ExamRoomWorkspace $workspace, ExamScoreWorkspace $scores): void
    {
        $this->galatNilai = null;
        $this->berhasil = null;
        $room = $this->room($workspace);
        $role = (string) $this->role($workspace);
        $bagian = $scores->sections($room, $role);
        abort_if($bagian === [], 403, 'Anda tidak menilai rubrik pada tahap ini.');

        try {
            $scores->saveDraft($room, $bagian, $role, (int) auth()->id(), $scores->students($room['groupId']), $this->nilai, $this->fakta);
        } catch (RuleViolationException $e) {
            $this->galatNilai = collect($e->reasons)->map(fn ($reason): string => $reason->message)->implode(' ');

            return;
        }

        $this->resetValidation();
        $this->berhasil = 'Draf tersimpan. Nilai belum dikirim dan belum terkunci.';
    }

    /** Isi contoh nilai dan fakta (hanya demo lokal). */
    public function isiContohNilai(ExamRoomWorkspace $workspace, ExamScoreWorkspace $scores): void
    {
        abort_unless($this->demoAllowed(), 403);
        $room = $this->room($workspace);
        $bagian = $scores->sections($room, (string) $this->role($workspace));
        abort_if($bagian === [], 403);

        foreach ($scores->students($room['groupId']) as $i => $student) {
            foreach ($bagian as $section) {
                foreach ($section['items'] as $j => $butir) {
                    $this->nilai[$student['id']][$butir['id']] = 86 - ($i * 4) - ($j % 2 === 0 ? 0 : 2);
                    $this->fakta[$student['id']][$butir['id']] = 'Sesuai pengamatan: '.$butir['name'].'.';
                }
            }
        }
    }

    public function render(
        ExamRoomWorkspace $workspace,
        GroupAccessGate $gate,
        ExamScoreWorkspace $scores,
        ScoreRecapWorkspace $recap,
        ExamDefenseFilesService $defenseFiles,
    ): View {
        $room = $this->room($workspace);
        $role = (string) $this->role($workspace);
        $hasDbSchedule = $room['scheduleId'] > 0 && config('modul1.contracts') !== 'fake';
        $bagian = $hasDbSchedule ? $scores->sections($room, $role) : [];
        $mahasiswa = $bagian === [] ? [] : $scores->students($room['groupId']);
        $attendance = $workspace->latestAttendance($room['scheduleId']);
        $revision = $workspace->revisionStatus($room['scheduleId']);
        $group = $gate->summary($room['groupId']);

        $sim = $this->activeSimulasi();
        $berkasTersedia = $defenseFiles->hasSubmission($room['groupId'], $room['stageId'], $room['submissionStatus'], $sim);
        $statusHeader = $defenseFiles->statusBadge($room['closed'], $room['groupId'], $room['stageId'], $room['submissionStatus'], $sim);
        $berkasTerkunci = $berkasTersedia && ! $defenseFiles->scheduleOpen($room['scheduleStatus'], $sim);
        $berkasSidang = $berkasTersedia && ! $berkasTerkunci
            ? $defenseFiles->filesFor($group, $room['stageId'], $room['stageName'], (int) auth()->id())
            : [];
        $jumlahBerkasDipratinjau = count(array_filter($berkasSidang, static fn ($f): bool => $f->previewed));
        $totalBerkasDapatDibuka = count(array_filter($berkasSidang, static fn ($f): bool => $f->isAvailable()));
        $semuaBerkasDipratinjau = $berkasTersedia && $totalBerkasDapatDibuka > 0 && $jumlahBerkasDipratinjau === $totalBerkasDapatDibuka;

        $berkasPratinjauAktif = null;
        if ($this->pratinjauBerkasSidangKey !== null) {
            foreach ($berkasSidang as $row) {
                if ($row->key === $this->pratinjauBerkasSidangKey) {
                    $berkasPratinjauAktif = $row;
                    break;
                }
            }
        }

        $terkirim = $attendance !== null;
        $keputusan = $room['closed'];
        $feedbackSaya = $workspace->latestFeedbackData($room['scheduleId'], (int) auth()->id());
        $feedbackTerkirim = $feedbackSaya !== null;

        $minutes = $workspace->latestMinutes($room['scheduleId']);
        $decision = $workspace->decision($room['scheduleId']);
        $isKetua = $role === 'supervisor_1';
        $konfirmasiSaya = $minutes !== null && collect($minutes['confirmations'])->contains(fn ($c): bool => $c->lecturerId === (int) auth()->id());
        $keputusanSelesai = $keputusan || ($isKetua ? $minutes !== null : $konfirmasiSaya);
        $tanpaRevisi = $decision !== null && ! $decision->opensRevision();
        $revisiSelesai = $revision === 'completed' || $tanpaRevisi;

        if ($statusHeader['beforeSchedule']) {
            $tahapAnda = 'Ringkasan';
            $status = [
                'ringkasan' => 'berjalan',
                'berkas' => $semuaBerkasDipratinjau ? 'selesai' : 'belum',
                'daftar-hadir' => 'belum',
                'pelaksanaan' => 'belum',
                'keputusan' => 'belum',
                'revisi' => 'belum',
            ];
        } else {
            $tahapAnda = match (true) {
                ! $terkirim => 'Daftar hadir',
                ! $feedbackTerkirim && ! $keputusan => 'Pelaksanaan & masukan',
                ! $keputusanSelesai => 'Keputusan & berita acara',
                $revisiSelesai => 'Selesai',
                default => 'Revisi',
            };

            // Status tab: selesai | berjalan | belum
            $status = [
                'ringkasan' => 'selesai',
                'berkas' => ($semuaBerkasDipratinjau || $keputusan) ? 'selesai' : 'belum',
                'daftar-hadir' => $terkirim ? 'selesai' : 'berjalan',
                'pelaksanaan' => match (true) {
                    $keputusan, $feedbackTerkirim => 'selesai',
                    $terkirim => 'berjalan',
                    default => 'belum',
                },
                'keputusan' => match (true) {
                    $keputusanSelesai => 'selesai',
                    $feedbackTerkirim => 'berjalan',
                    default => 'belum',
                },
                'revisi' => match (true) {
                    $revisiSelesai => 'selesai',
                    $keputusanSelesai => 'berjalan',
                    default => 'belum',
                },
            ];
        }

        return view('modul2-assessment::livewire.exam-room-page', [
            'room' => $room,
            'daring' => $hasDbSchedule ? app(OnlineSessionWorkspace::class)->find($room['scheduleId']) : null, // F08.10
            'group' => $group,
            'role' => $role,
            'roleLabel' => ExamRoomWorkspace::ROLE_LABELS[$role],
            'isKetua' => $isKetua,
            'ketuaName' => $workspace->lecturerName($room['groupId'], 'supervisor_1'),
            'stages' => $workspace->stages($room['groupId'], $room['stageId'], $room['stageName']),
            'attendance' => $attendance,
            'tahapAnda' => $tahapAnda,
            'status' => $status,
            'statusHeader' => $statusHeader,
            'berkasTersedia' => $berkasTersedia,
            'berkasTerkunci' => $berkasTerkunci,
            'berkasSidang' => $berkasSidang,
            'jumlahBerkasDipratinjau' => $jumlahBerkasDipratinjau,
            'berkasPratinjauAktif' => $berkasPratinjauAktif,
            'demo' => $this->demoAllowed(),
            'namaBerkas' => $this->berkasContoh ? 'berkas-contoh' : $this->berkas?->getClientOriginalName(),
            'feedbackSaya' => $feedbackTerkirim ? $this->feedbackSayaDetail($workspace, $feedbackSaya) : null,
            'feedbackLain' => array_values(array_filter(
                $workspace->feedbackOverview($room['groupId'], $room['scheduleId']),
                fn (array $row): bool => $row['lecturerId'] !== (int) auth()->id(),
            )),
            'namaFeedback' => $this->feedbackContoh ? 'berkas-contoh' : $this->berkasFeedback?->getClientOriginalName(),
            'namaFeedbackContoh' => $this->namaFeedbackContoh($role, $room['stageShort'], $group->officialCode),
            'feedbackSemua' => $workspace->feedbackOverview($room['groupId'], $room['scheduleId']),
            'minutes' => $minutes,
            'decision' => $decision,
            'revisiInfo' => $workspace->revisionInfo($room['scheduleId']),
            'konfirmasiSaya' => $konfirmasiSaya,
            'nomorBa' => $workspace->minutesNumber($room['groupId'], $room['scheduleId'], $room['stageName'], $room['stageShort']),
            'namaBa' => $this->baContoh ? 'berkas-contoh' : $this->berkasBa?->getClientOriginalName(),
            'namaBaContoh' => $this->namaBaContoh($room['stageShort'], $group->officialCode),
            'hasilOpsi' => AssessmentOutcome::cases(),
            'rekap' => ($this->tab === 'keputusan' && $hasDbSchedule) ? $recap->recap($room, $scores->students($room['groupId'])) : null,
            'bagianRubrik' => $bagian,
            'mahasiswa' => $mahasiswa,
            'lembarNilai' => $bagian === [] ? [] : $scores->sheets($room['scheduleId'], (int) auth()->id()),
            'totalNilai' => $bagian === [] ? [] : $scores->previewTotals($bagian, $mahasiswa, $this->nilai),
            'dataBimbingan' => $bagian !== [] && str_starts_with($role, 'supervisor') ? $scores->guidance($room['groupId'], $room['stageId'], $mahasiswa) : null,
            'kurangBa' => ($isKetua && $hasDbSchedule) ? $this->syaratBeritaAcara($workspace, $room) : null,
        ]);
    }

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        return [
            'berkas' => $this->berkasContoh ? ['nullable'] : ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'berkasFeedback' => $this->feedbackContoh ? ['nullable'] : ['required', 'file', 'mimes:pdf,docx', 'max:10240'],
            'berkasBa' => $this->baContoh ? ['nullable'] : ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'hasil' => ['required', 'in:passed_without_revision,passed_with_revision,failed_retake'],
        ];
    }

    /** @return array<string, string> */
    protected function messages(): array
    {
        return [
            'berkas.required' => 'Berkas daftar hadir wajib diunggah.',
            'berkas.mimes' => 'Daftar hadir harus berformat PDF, JPG, atau PNG.',
            'berkas.max' => 'Ukuran berkas daftar hadir maksimal 10 MB.',
            'berkasBa.required' => 'Berkas berita acara wajib diunggah.',
            'berkasBa.mimes' => 'Berita acara harus berformat PDF, JPG, atau PNG.',
            'berkasBa.max' => 'Ukuran berita acara maksimal 10 MB.',
            'hasil.required' => 'Hasil sesuai berita acara wajib dipilih.',
            'hasil.in' => 'Hasil yang dipilih tidak valid.',
            'berkasFeedback.required' => 'Berkas lembar feedback wajib diunggah.',
            'berkasFeedback.mimes' => 'Lembar feedback harus berformat PDF atau DOCX.',
            'berkasFeedback.max' => 'Ukuran lembar feedback maksimal 10 MB.',
        ];
    }

    /**
     * Konteks jadwal atau kelompok untuk dosen kelompok; 404 bila jadwal/kelompok tidak ada, 403 bila bukan dosen kelompok.
     *
     * @return array{scheduleId: int, groupId: int, stageId: int, stageName: string, stageShort: string, examDate: string, closed: bool, submissionStatus: ?string}
     */
    private function room(ExamRoomWorkspace $workspace): array
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->account_type === AccountType::Lecturer, 403);

        if ($this->groupId !== null && $this->scheduleId <= 0) {
            $room = $workspace->groupContext($this->groupId);
        } else {
            $room = $workspace->context($this->scheduleId);
            if ($room === null && $this->activeSimulasi() !== '' && $this->scheduleId > 0) {
                $room = $workspace->groupContext($this->scheduleId, SampleData::STAGE_SEMPRO);
            }
        }

        $room ?? abort(404, 'Jadwal tidak ditemukan.');
        abort_if($workspace->roleOf($room['groupId'], $user->id) === null, 403, 'Anda bukan dosen penilai kelompok ini.');

        return $room;
    }

    private function activeSimulasi(): string
    {
        if (! $this->demoAllowed()) {
            return '';
        }

        $candidate = strtolower(trim($this->simulasi !== '' ? $this->simulasi : (string) request()->query('simulasi', '')));

        return in_array($candidate, ['kosong', 'berkas'], true) ? $candidate : '';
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

    private function namaBaContoh(string $stageShort, string $code): string
    {
        return "Berita_Acara_{$stageShort}_{$code}_terisi.pdf";
    }

    private function namaFeedbackContoh(string $role, string $stageShort, string $code): string
    {
        $peran = match ($role) {
            'supervisor_1' => 'Pembimbing_1',
            'supervisor_2' => 'Pembimbing_2',
            'examiner_1' => 'Penguji_1',
            default => 'Penguji_2',
        };

        return "Feedback_{$peran}_{$stageShort}_{$code}_terisi.pdf";
    }

    /** @return array{record: FeedbackSheet, fileName: string, uploaderName: string} */
    private function feedbackSayaDetail(ExamRoomWorkspace $workspace, FeedbackSheet $sheet): array
    {
        return [
            'record' => $sheet,
            'fileName' => (string) DB::table('files')->where('id', $sheet->feedbackFileId)->value('original_name'),
            'uploaderName' => (string) auth()->user()?->name,
        ];
    }

    private function demoAllowed(): bool
    {
        return app()->environment('local', 'testing');
    }

    private function sampleFile(string $name, string $mime = 'application/pdf'): UploadedFile
    {
        abort_unless($this->demoAllowed(), 403);

        $path = (string) tempnam(sys_get_temp_dir(), 'hdr');
        file_put_contents($path, "%PDF-1.4\n%%EOF");

        return new UploadedFile($path, $name, $mime, null, true);
    }
}
