<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Livewire;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Fakes\SampleData;
use App\Contracts\Modul1\Files\FileRule;
use App\Contracts\Modul1\Files\FileStorageService;
use App\Contracts\Modul1\Files\FileStoreRequest;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Groups\GroupSummary;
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
use App\Modules\Modul2\Features\Assessment\Services\UploadDraftStore;
use App\Modules\Modul2\Features\Revisions\Models\Revision;
use App\Modules\Modul2\Features\Revisions\Services\RevisionListService;
use App\Modules\Modul2\Features\Revisions\Services\RevisionWorkspace;
use Illuminate\Contracts\View\View;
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

    public bool $tampilkanKonfirmasi = false;

    /** @var TemporaryUploadedFile|null */
    public $berkasFeedback = null;

    public bool $konfirmasiFeedback = false;

    /** @var TemporaryUploadedFile|null */
    public $berkasBa = null;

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

        // Temuan demo 21: hasil berita acara yang dipilih pada draf dipulihkan.
        if ($this->scheduleId > 0 && config('modul1.contracts') !== 'fake') {
            $drafBa = app(UploadDraftStore::class)->find($this->scheduleId, (int) auth()->id(), UploadDraftStore::MINUTES);
            if ($drafBa !== null && $drafBa['outcome'] !== null) {
                $this->hasil = $drafBa['outcome'];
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

    /** Temuan demo 12: tandai semua berkas sidang yang tersedia sebagai sudah dipratinjau (tercatat seperti pratinjau biasa). */
    public function tandaiSemuaPratinjau(
        ExamRoomWorkspace $workspace,
        GroupAccessGate $gate,
        ExamDefenseFilesService $defenseFiles,
    ): void {
        $room = $this->room($workspace);
        $sim = $this->activeSimulasi();

        if (! $defenseFiles->hasSubmission($room['groupId'], $room['stageId'], $room['submissionStatus'], $sim)
            || ! $defenseFiles->scheduleOpen($room['scheduleStatus'], $sim)) {
            return;
        }

        $role = (string) $workspace->roleOf($room['groupId'], (int) auth()->id());
        $group = $gate->summary($room['groupId']);

        foreach ($defenseFiles->filesFor($group, $room['stageId'], $room['stageName'], (int) auth()->id()) as $item) {
            if (! $item->isAvailable() || $item->previewed) {
                continue;
            }

            $defenseFiles->recordPreview(
                group: $group,
                stageId: $room['stageId'],
                stageName: $room['stageName'],
                scheduleId: $room['scheduleId'] > 0 ? $room['scheduleId'] : null,
                userId: (int) auth()->id(),
                userName: (string) auth()->user()?->name,
                role: $role,
                roleLabel: ExamRoomWorkspace::ROLE_LABELS[$role],
                fileKey: $item->key,
            );
        }

        $this->galat = null;
    }

    public function tutupPratinjauBerkasSidang(): void
    {
        $this->pratinjauBerkasSidangKey = null;
        $this->pratinjauBerkasSidangUrl = null;
        $this->pratinjauBerkasSidangWaktu = null;
    }

    /** Temuan demo 14: berkas daftar hadir yang dipilih langsung tersimpan sebagai draf, lalu konfirmasi kirim dibuka. */
    public function updatedBerkas(): void
    {
        $this->galat = null;
        $this->berhasil = null;
        $this->validateOnly('berkas');
        $room = $this->ketuaSidang(app(ExamRoomWorkspace::class));

        $this->simpanDrafUnggahan(UploadDraftStore::ATTENDANCE, $this->berkas, 'daftar_hadir', ['pdf', 'jpg', 'jpeg', 'png'], $room);
        $this->reset('berkas');
        $this->tampilkanKonfirmasi = true;
    }

    /** Menutup konfirmasi; draf tetap tersimpan dan dapat dikirim nanti. */
    public function batalKonfirmasi(): void
    {
        $this->tampilkanKonfirmasi = false;
        $this->reset('berkas');
    }

    public function kirim(ExamRoomWorkspace $workspace, AttendanceSheetService $service, UploadDraftStore $drafts): void
    {
        $this->galat = null;
        $this->berhasil = null;
        $room = $this->ketuaSidang($workspace);
        $draf = $drafts->find($this->scheduleId, (int) auth()->id(), UploadDraftStore::ATTENDANCE);

        if ($draf === null) {
            $this->tampilkanKonfirmasi = false;
            $this->validateOnly('berkas'); // tanpa draf: aturan 'required' berlaku

            return;
        }

        $latest = $workspace->latestAttendanceData($this->scheduleId);

        try {
            $sheet = $service->upload($latest, $draf['fileId'], (int) auth()->id(), $room['closed']);
        } catch (RuleViolationException $e) {
            $this->galat = $e->reasons[0]->message ?? $e->getMessage();
            $this->tampilkanKonfirmasi = false;

            return;
        }

        $workspace->saveAttendance($this->scheduleId, $sheet);
        $drafts->forget($this->scheduleId, (int) auth()->id(), UploadDraftStore::ATTENDANCE);

        $this->tampilkanKonfirmasi = false;
        $this->reset('berkas');
        $this->berhasil = 'Daftar hadir terkirim.';
    }

    /** Temuan demo 16: berkas lembar feedback yang dipilih langsung tersimpan sebagai draf. */
    public function updatedBerkasFeedback(): void
    {
        $this->galat = null;
        $this->berhasil = null;
        $this->validateOnly('berkasFeedback');
        $room = $this->room(app(ExamRoomWorkspace::class));
        abort_if($this->role(app(ExamRoomWorkspace::class)) === null, 403);

        $this->simpanDrafUnggahan(UploadDraftStore::FEEDBACK, $this->berkasFeedback, 'feedback', ['pdf', 'docx'], $room);
        $this->reset('berkasFeedback');
        $this->konfirmasiFeedback = true;
    }

    public function batalKonfirmasiFeedback(): void
    {
        $this->konfirmasiFeedback = false;
        $this->reset('berkasFeedback');
    }

    /** F08.3: dosen mengirim lembar feedback miliknya; unggah ulang membentuk versi baru. */
    public function kirimFeedback(ExamRoomWorkspace $workspace, FeedbackSheetService $service, UploadDraftStore $drafts): void
    {
        $this->galat = null;
        $this->berhasil = null;
        $room = $this->room($workspace);
        $role = (string) $workspace->roleOf($room['groupId'], (int) auth()->id());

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

        $draf = $drafts->find($this->scheduleId, (int) auth()->id(), UploadDraftStore::FEEDBACK);

        if ($draf === null) {
            $this->konfirmasiFeedback = false;
            $this->validateOnly('berkasFeedback'); // tanpa draf: aturan 'required' berlaku

            return;
        }

        $latest = $workspace->latestFeedbackData($this->scheduleId, (int) auth()->id());
        $sheet = $service->submit($latest, (int) auth()->id(), $role, null, $draf['fileId']);
        $workspace->saveFeedback($this->scheduleId, $room['groupId'], $sheet);
        $drafts->forget($this->scheduleId, (int) auth()->id(), UploadDraftStore::FEEDBACK);

        $this->konfirmasiFeedback = false;
        $this->reset('berkasFeedback');
        $this->berhasil = 'Lembar feedback terkirim.';
    }

    /** Temuan demo 21: berkas berita acara yang dipilih langsung tersimpan sebagai draf beserta hasil yang dipilih. */
    public function updatedBerkasBa(): void
    {
        $this->galat = null;
        $this->berhasil = null;
        $this->validateOnly('berkasBa');
        $room = $this->ketuaSidang(app(ExamRoomWorkspace::class));

        $this->simpanDrafUnggahan(UploadDraftStore::MINUTES, $this->berkasBa, 'berita_acara', ['pdf', 'jpg', 'jpeg', 'png'], $room, $this->hasilValid());
        $this->reset('berkasBa');
        $this->konfirmasiBa = true;
    }

    /** Pilihan hasil berita acara ikut tersimpan pada draf. */
    public function updatedHasil(): void
    {
        if ($this->scheduleId > 0) {
            app(UploadDraftStore::class)->setOutcome($this->scheduleId, (int) auth()->id(), $this->hasilValid());
        }
    }

    public function batalKonfirmasiBa(): void
    {
        $this->konfirmasiBa = false;
        $this->reset('berkasBa');
    }

    /** Membuka kembali konfirmasi kirim untuk draf yang tersimpan. */
    public function lanjutkanDraf(string $jenis): void
    {
        $this->galat = null;
        $this->berhasil = null;

        match ($jenis) {
            UploadDraftStore::ATTENDANCE => $this->tampilkanKonfirmasi = true,
            UploadDraftStore::FEEDBACK => $this->konfirmasiFeedback = true,
            UploadDraftStore::MINUTES => $this->konfirmasiBa = true,
            default => null,
        };
    }

    public function hapusDraf(string $jenis, UploadDraftStore $drafts): void
    {
        if (! in_array($jenis, [UploadDraftStore::ATTENDANCE, UploadDraftStore::FEEDBACK, UploadDraftStore::MINUTES], true)) {
            return;
        }

        $drafts->forget($this->scheduleId, (int) auth()->id(), $jenis);
        $this->tampilkanKonfirmasi = $this->konfirmasiFeedback = $this->konfirmasiBa = false;
        $this->berhasil = 'Draf dihapus.';
    }

    /** F08.6: Ketua Sidang mengirim berita acara dan memilih hasil; unggah ulang membentuk versi baru. */
    public function kirimBa(ExamRoomWorkspace $workspace, AssessmentMinutesService $service, UploadDraftStore $drafts): void
    {
        $this->galat = null;
        $this->berhasil = null;
        $room = $this->ketuaSidang($workspace);
        $this->validateOnly('hasil');

        $syarat = $this->syaratBeritaAcara($workspace, $room);

        if ($syarat !== null) {
            $this->galat = $syarat;
            $this->konfirmasiBa = false;

            return;
        }

        $draf = $drafts->find($this->scheduleId, (int) auth()->id(), UploadDraftStore::MINUTES);

        if ($draf === null) {
            $this->konfirmasiBa = false;
            $this->validateOnly('berkasBa'); // tanpa draf: aturan 'required' berlaku

            return;
        }

        $latest = $workspace->latestMinutes($this->scheduleId);
        $number = $workspace->minutesNumber($room['groupId'], $this->scheduleId, $room['stageName'], $room['stageShort']);
        $outcome = AssessmentOutcome::from($this->hasil);
        $pending = $workspace->pendingAssessorRoles($room['stageName'], $this->scheduleId);

        try {
            $minutes = $service->submit($workspace->decision($this->scheduleId), $latest['record'] ?? null, $number, $outcome, $draf['fileId'], $pending, (int) auth()->id());
        } catch (RuleViolationException $e) {
            $this->galat = $e->reasons[0]->message ?? $e->getMessage();
            $this->konfirmasiBa = false;

            return;
        }

        $workspace->saveMinutes($this->scheduleId, $minutes);
        $drafts->forget($this->scheduleId, (int) auth()->id(), UploadDraftStore::MINUTES);

        $this->konfirmasiBa = false;
        $this->reset('berkasBa');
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
                body: 'Revisi kelompok dibuka. Tetapkan tenggat revisi pada tab Revisi di Ruang Ujian.',
                routeName: 'm2.exam-room.show',
                routeParams: ['schedule' => $this->scheduleId, 'tab' => 'revisi'],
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

        $drafts = app(UploadDraftStore::class);
        $drafHadir = $hasDbSchedule ? $drafts->find($room['scheduleId'], (int) auth()->id(), UploadDraftStore::ATTENDANCE) : null;
        $drafFeedback = $hasDbSchedule ? $drafts->find($room['scheduleId'], (int) auth()->id(), UploadDraftStore::FEEDBACK) : null;
        $drafBa = $hasDbSchedule ? $drafts->find($room['scheduleId'], (int) auth()->id(), UploadDraftStore::MINUTES) : null;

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
            'ringkasan' => $this->tab === 'ringkasan' ? $this->ringkasan($workspace, $scores, $group) : null,
            'demo' => $this->demoAllowed(),
            'drafHadir' => $drafHadir,
            'namaBerkas' => $drafHadir['fileName'] ?? null,
            'feedbackSaya' => $feedbackTerkirim ? $this->feedbackSayaDetail($workspace, $feedbackSaya) : null,
            'feedbackLain' => array_values(array_filter(
                $workspace->feedbackOverview($room['groupId'], $room['scheduleId']),
                fn (array $row): bool => $row['lecturerId'] !== (int) auth()->id(),
            )),
            'drafFeedback' => $drafFeedback,
            'namaFeedback' => $drafFeedback['fileName'] ?? null,
            'feedbackSemua' => $workspace->feedbackOverview($room['groupId'], $room['scheduleId']),
            'minutes' => $minutes,
            'decision' => $decision,
            'revisiInfo' => $workspace->revisionInfo($room['scheduleId']),
            'konfirmasiSaya' => $konfirmasiSaya,
            'nomorBa' => $workspace->minutesNumber($room['groupId'], $room['scheduleId'], $room['stageName'], $room['stageShort']),
            'drafBa' => $drafBa,
            'namaBa' => $drafBa['fileName'] ?? null,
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
            'berkas' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'berkasFeedback' => ['required', 'file', 'mimes:pdf,docx', 'max:10240'],
            'berkasBa' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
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

    /** @return array{record: FeedbackSheet, fileName: string, uploaderName: string} */
    private function feedbackSayaDetail(ExamRoomWorkspace $workspace, FeedbackSheet $sheet): array
    {
        return [
            'record' => $sheet,
            'fileName' => (string) DB::table('files')->where('id', $sheet->feedbackFileId)->value('original_name'),
            'uploaderName' => (string) auth()->user()?->name,
        ];
    }

    /**
     * Temuan demo 11: anggota dan dosen panitia untuk tab Ringkasan, dari sumber yang sama dengan bagian lain Ruang Ujian.
     *
     * @return array{anggota: list<array{name: string, detail: string}>, panitia: list<array{name: string, role: string}>}
     */
    private function ringkasan(ExamRoomWorkspace $workspace, ExamScoreWorkspace $scores, GroupSummary $group): array
    {
        if (config('modul1.contracts') === 'fake') {
            $peran = [
                GroupRole::PrimarySupervisor->value => 'supervisor_1', GroupRole::SecondarySupervisor->value => 'supervisor_2',
                GroupRole::Examiner1->value => 'examiner_1', GroupRole::Examiner2->value => 'examiner_2',
            ];
            $panitia = [];
            foreach ($group->lecturers as $l) {
                if (isset($peran[$l->role->value])) {
                    $panitia[$peran[$l->role->value]] = ['name' => $l->name, 'role' => ExamRoomWorkspace::FEEDBACK_LABELS[$peran[$l->role->value]]];
                }
            }

            return [
                'anggota' => array_map(static fn ($m): array => ['name' => $m->name, 'detail' => $m->username], $group->members),
                'panitia' => array_values(array_filter(array_map(static fn (string $r): ?array => $panitia[$r] ?? null, array_keys(ExamRoomWorkspace::FEEDBACK_LABELS)))),
            ];
        }

        $panitia = [];
        foreach (ExamRoomWorkspace::FEEDBACK_LABELS as $role => $label) {
            $nama = $workspace->lecturerName($group->id, $role);
            if ($nama !== null) {
                $panitia[] = ['name' => $nama, 'role' => $label];
            }
        }

        return [
            'anggota' => array_map(static fn (array $s): array => ['name' => $s['name'], 'detail' => ''], $scores->students($group->id)),
            'panitia' => $panitia,
        ];
    }

    /**
     * Simpan berkas pilihan dosen lewat FileStorageService lalu catat sebagai draf (menggantikan draf lama).
     *
     * @param  list<string>  $ekstensi
     * @param  array{groupId: int, stageId: int}  $room
     */
    private function simpanDrafUnggahan(string $jenis, mixed $berkas, string $kindBerkas, array $ekstensi, array $room, ?string $outcome = null): void
    {
        abort_if($this->scheduleId <= 0, 404);

        $metadata = app(FileStorageService::class)->store($berkas, new FileStoreRequest(
            uploadedBy: (int) auth()->id(),
            kind: $kindBerkas,
            rule: new FileRule($ekstensi, 10),
            groupId: $room['groupId'],
            stageId: $room['stageId'],
        ));

        app(UploadDraftStore::class)->put($this->scheduleId, (int) auth()->id(), $jenis, $metadata->id, $outcome);
    }

    private function hasilValid(): ?string
    {
        return AssessmentOutcome::tryFrom($this->hasil)?->value;
    }

    private function demoAllowed(): bool
    {
        return app()->environment('local', 'testing');
    }
}
