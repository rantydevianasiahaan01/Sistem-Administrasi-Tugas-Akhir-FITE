<?php

declare(strict_types=1);

use App\Contracts\Modul1\Fakes\FakeFileStorageService;
use App\Contracts\Modul1\Fakes\FakeNotificationService;
use App\Contracts\Modul1\Fakes\SampleData as S;
use App\Contracts\Modul1\Files\FileMetadata;
use App\Contracts\Modul1\Files\FileRule;
use App\Contracts\Modul1\Files\FileStorageService;
use App\Contracts\Modul1\Files\FileStoreRequest;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Contracts\Modul1\Readiness\GroupReadiness;
use App\Contracts\Modul1\Readiness\ReadinessService;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul2\Features\Submissions\Data\ApprovalStep;
use App\Modules\Modul2\Features\Submissions\Data\SubmissionStatus;
use App\Modules\Modul2\Features\Submissions\Livewire\StudentSubmissionPage;
use App\Modules\Modul2\Features\Submissions\Services\EligibilityGateService;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionService;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionStore;
use App\Shared\Providers\Modul1ContractFallbackProvider;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\Features\Modul2\Support\PengujiDitetapkan;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    config(['modul1.contracts' => 'fake']);
    (new Modul1ContractFallbackProvider(app()))->boot();
    app(SubmissionStore::class)->clear();
    PengujiDitetapkan::pasang();
});

function buatPenggunaUji(int $id, AccountType $type = AccountType::Student): User
{
    return (new User)->forceFill([
        'id' => $id,
        'name' => S::userName($id),
        'username' => S::loginOf($id),
        'account_type' => $type,
        'study_program_id' => $type === AccountType::Baaf ? null : S::STUDY_PROGRAM_ID,
        'class' => $type === AccountType::Student ? 'IF-22' : null,
        'is_active' => true,
        'must_change_password' => false,
    ]);
}

describe('route & otorisasi halaman pengajuan seminar/sidang', function () {
    it('mengalihkan tamu ke halaman login', function () {
        $this->get(route('m2.submissions.index'))->assertRedirect('/login');
        $this->get(route('m2.submissions.group', ['group' => 1]))->assertRedirect('/login');
    });

    it('menampilkan halaman pengajuan untuk mahasiswa anggota kelompok (200)', function () {
        $this->withoutVite();
        $mhs = buatPenggunaUji(S::M1);

        $this->actingAs($mhs)
            ->get(route('m2.submissions.index'))
            ->assertOk()
            ->assertSee('Sistem Administrasi')
            ->assertSee('TA FITE')
            ->assertSee('NIM 11S22001 · Peserta TA 2026/2027')
            ->assertSee('Seminar & Sidang')
            ->assertSee('Ringkasan Asesmen')
            ->assertSee('Pengajuan Seminar/Sidang')
            ->assertSee('Seminar Proposal · aktif')
            ->assertSee('Jadwal pelaksanaan')
            ->assertSee('Belum dijadwalkan')
            ->assertSee('Dokumen wajib Seminar Proposal')
            ->assertSee('Formulir bimbingan TA-I')
            ->assertSee('Dosen penguji ditetapkan')
            ->assertSee('Berkas yang ikut diajukan');

        $this->actingAs($mhs)
            ->get(route('m2.submissions.group', ['group' => 1]))
            ->assertOk()
            ->assertSee('Pemeriksaan Otomatis Syarat Maju');
    });

    it('menolak mahasiswa dari kelompok lain yang membuka pengajuan kelompok (403, AC-F06.6-03)', function () {
        $this->withoutVite();
        $mhsKelompok2 = buatPenggunaUji(S::M4);

        $this->actingAs($mhsKelompok2)
            ->get(route('m2.submissions.group', ['group' => 1]))
            ->assertForbidden();
    });

    it('mengizinkan Dosen Pembimbing melihat halaman kelompok dalam mode baca tanpa hak kirim', function () {
        $dosen = buatPenggunaUji(S::D1, AccountType::Lecturer);

        Livewire::actingAs($dosen)
            ->test(StudentSubmissionPage::class, ['groupId' => 1])
            ->assertSee('Mode Pemantauan Pengajuan')
            ->assertDontSeeHtml('wire:click="mintaKonfirmasi"')
            ->call('submit')
            ->assertForbidden();
    });
});

describe('F06.1 pengajuan sesuai tahap aktif & validasi berkas', function () {
    it('hanya mengizinkan pengajuan pada tahap aktif kelompok (AC-F06.1-01)', function () {
        $mhs = buatPenggunaUji(S::M1);

        Livewire::actingAs($mhs)
            ->test(StudentSubmissionPage::class)
            ->assertSet('selectedStageId', S::STAGE_SEMPRO)
            ->assertSee('Seminar Proposal')
            ->assertSee('Sidang TA-I')
            ->assertSee('Seminar Hasil')
            ->assertSee('Sidang TA-II')
            ->call('selectStage', S::STAGE_SIDANG)
            ->assertSee('Sidang TA-II belum dibuka')
            ->call('submit')
            ->assertSee('Hanya kegiatan pada tahap aktif kelompok yang dapat diajukan.');

        expect(app(SubmissionService::class)->findSubmission(1, S::STAGE_SIDANG))->toBeNull();
    });

    it('menandai Sidang TA-II sebagai tahap aktif untuk kelompok TAIF-4 yang sudah memiliki penguji', function () {
        $mhsTaif4 = buatPenggunaUji(S::M8);

        Livewire::actingAs($mhsTaif4)
            ->test(StudentSubmissionPage::class)
            ->assertSet('selectedStageId', S::STAGE_SIDANG)
            ->assertSee('Sidang TA-II')
            ->assertSee('Siap diajukan');
    });

    it('mengirim pengajuan yang lolos gate ke antrean Dosen Pembimbing tanpa langkah BAAF (AC-F06.1-02, AC-F06.4-03)', function () {
        $mhs = buatPenggunaUji(S::M1);
        $pdf = UploadedFile::fake()->create('proposal_taif1.pdf', 512, 'application/pdf');

        Livewire::actingAs($mhs)
            ->test(StudentSubmissionPage::class)
            ->set('berkasPengajuan', $pdf)
            ->set('labelBerkas', 'Naskah Proposal Final')
            ->set('catatanPengajuan', 'Mohon kesediaan Ibu/Bapak memeriksa proposal kami.')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSee('Pengajuan Seminar Proposal berhasil dikirim')
            ->assertSee('Menunggu Dosen Pembimbing')
            ->assertSee('proposal_taif1.pdf');

        $record = app(SubmissionService::class)->findSubmission(1, S::STAGE_SEMPRO);
        expect($record)->not->toBeNull()
            ->and($record->status)->toBe(SubmissionStatus::PendingSupervisor)
            ->and($record->approvalChain)->toBe([ApprovalStep::Supervisor, ApprovalStep::Coordinator])
            ->and($record->cycle)->toBe(1)
            ->and($record->files)->toHaveCount(1);

        /** @var FakeFileStorageService $storage */
        $storage = app(FileStorageService::class);
        expect($storage->stored())->toHaveCount(1);

        /** @var FakeNotificationService $notif */
        $notif = app(NotificationService::class);
        expect($notif->sentTo(S::D1))->toHaveCount(1);
    });

    it('menolak pengajuan ganda saat pengajuan tahap aktif masih diproses (AC-F06.1-03)', function () {
        $mhs = buatPenggunaUji(S::M1);
        $pdf1 = UploadedFile::fake()->create('proposal_v1.pdf', 300, 'application/pdf');
        $pdf2 = UploadedFile::fake()->create('proposal_v2.pdf', 300, 'application/pdf');

        $lw = Livewire::actingAs($mhs)->test(StudentSubmissionPage::class);
        $lw->set('berkasPengajuan', $pdf1)->call('submit')->assertHasNoErrors();

        $lw->set('berkasPengajuan', $pdf2)
            ->call('submit')
            ->assertSee('tidak dapat dikirim ganda');

        $record = app(SubmissionService::class)->findSubmission(1, S::STAGE_SEMPRO);
        expect($record?->files)->toHaveCount(1);
    });

    it('menolak berkas non-PDF dan tidak menyimpan pengajuan (AC-F06.1-04)', function () {
        $mhs = buatPenggunaUji(S::M1);
        $docx = UploadedFile::fake()->create('proposal.docx', 200, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');

        Livewire::actingAs($mhs)
            ->test(StudentSubmissionPage::class)
            ->set('berkasPengajuan', $docx)
            ->call('submit')
            ->assertHasErrors(['berkasPengajuan']);

        expect(app(SubmissionService::class)->findSubmission(1, S::STAGE_SEMPRO))->toBeNull();
    });

    it('menampilkan pesan kesalahan dan tidak menyimpan pengajuan bila penyimpanan berkas gagal (AC-F06.1-04)', function () {
        app()->instance(FileStorageService::class, new class implements FileStorageService
        {
            public function store(UploadedFile $file, FileStoreRequest $request): FileMetadata
            {
                throw new RuntimeException('Disk penyimpanan penuh.');
            }

            public function replace(int $fileId, UploadedFile $file, int $actorId): FileMetadata
            {
                throw new RuntimeException('Tidak didukung.');
            }

            public function validate(UploadedFile $file, FileRule $rule): void {}
        });

        $mhs = buatPenggunaUji(S::M1);
        $pdf = UploadedFile::fake()->create('proposal_taif1.pdf', 256, 'application/pdf');

        Livewire::actingAs($mhs)
            ->test(StudentSubmissionPage::class)
            ->set('berkasPengajuan', $pdf)
            ->call('submit')
            ->assertSee('Gagal menyimpan berkas pengajuan ke penyimpanan. Pengajuan tidak disimpan, silakan coba kembali.');

        expect(app(SubmissionService::class)->findSubmission(1, S::STAGE_SEMPRO))->toBeNull();
    });
    it('menampilkan alur UI prototipe F06.1: banner penguji, daftar berkas + Lihat, dan modal konfirmasi Ya, ajukan', function () {
        $mhs = buatPenggunaUji(S::M1);

        $lw = Livewire::actingAs($mhs)
            ->test(StudentSubmissionPage::class)
            ->assertSee('Tahap aktif · TA-I · Ganjil 2026/2027')
            ->assertSee('Siap diajukan · Seminar Proposal')
            ->assertSee('Dosen penguji telah ditetapkan Koordinator TA:')
            ->assertSee(S::userName(S::D3))
            ->assertSee(S::userName(S::D4))
            ->assertSee('Proposal_TA_TAIF-1_v1.pdf')
            ->assertSee('Turnitin_Proposal_TA_TAIF-1_v1.pdf')
            ->assertSee('GenAI_Proposal_TA_TAIF-1_v1.pdf')
            ->assertSee('512 KB')
            ->assertSee('Lihat');

        // Uji pratinjau berkas dari tombol Lihat
        $lw->call('bukaPratinjau', 'doc-3110')
            ->assertSet('pratinjauKey', 'doc-3110')
            ->assertSee('Berkas Modul 1')
            ->call('tutupPratinjau')
            ->assertSet('pratinjauKey', null);

        // Klik tombol Ajukan Seminar Proposal -> muncul modal konfirmasi -> Batal menutup modal
        $lw->call('mintaKonfirmasi')
            ->assertSet('tampilkanKonfirmasi', true)
            ->assertSee('Ajukan Seminar Proposal?')
            ->assertSee('Batal')
            ->assertSee('Ya, ajukan')
            ->call('batalKonfirmasi')
            ->assertSet('tampilkanKonfirmasi', false);

        expect(app(SubmissionService::class)->findSubmission(1, S::STAGE_SEMPRO))->toBeNull();

        // Buka modal lagi lalu klik Ya, ajukan -> pengajuan terkirim tanpa wajib unggah manual ulang
        $lw->call('mintaKonfirmasi')
            ->call('submit')
            ->assertSet('tampilkanKonfirmasi', false)
            ->assertSee('Pengajuan Seminar Proposal berhasil dikirim')
            ->assertSee('Menunggu Dosen Pembimbing');

        expect(app(SubmissionService::class)->findSubmission(1, S::STAGE_SEMPRO)?->status)
            ->toBe(SubmissionStatus::PendingSupervisor);
    });
});

describe('F06.2 gate otomatis kelayakan & pengajuan ulang', function () {
    it('menolak pengajuan kelompok yang belum memenuhi syarat dengan daftar alasan lengkap (AC-F06.2-01)', function () {
        $mhsTaif2 = buatPenggunaUji(S::M4);
        $pdf = UploadedFile::fake()->create('proposal_taif2.pdf', 400, 'application/pdf');

        Livewire::actingAs($mhsTaif2)
            ->test(StudentSubmissionPage::class)
            ->assertSee('Belum memenuhi')
            ->assertDontSee('Belum memenuhi syarat maju')
            ->assertSee('Bimbingan valid baru 6 dari minimal 8.')
            ->assertSee('Hasil Turnitin belum divalidasi Koordinator TA.')
            ->assertSee('Pengajuan belum dapat dikirim. Lengkapi bagian yang kurang, lalu kembali ke halaman ini.')
            ->call('mintaKonfirmasi')
            ->assertSet('tampilkanKonfirmasi', false)
            ->set('berkasPengajuan', $pdf)
            ->call('submit')
            ->assertSee('Pengajuan ditolak oleh Gate Otomatis karena syarat kelayakan belum terpenuhi.')
            ->assertSee('Bimbingan valid baru 6 dari minimal 8.')
            ->assertSee('Hasil Turnitin belum divalidasi Koordinator TA.');

        // Tidak masuk ke antrean persetujuan pembimbing
        expect(app(SubmissionService::class)->findSubmission(2, S::STAGE_SEMPRO))->toBeNull();
    });

    it('menampilkan simulasi pratinjau Gate Gagal (?simulasi=gate-gagal) sesuai prototipe dengan tombol disabled', function () {
        $this->withoutVite();
        $mhs = buatPenggunaUji(S::M1);

        $this->actingAs($mhs)
            ->get(route('m2.submissions.index', ['simulasi' => 'gate-gagal']))
            ->assertOk()
            ->assertSee('Belum memenuhi')
            ->assertDontSee('Siap diajukan · Seminar Proposal')
            ->assertSee('Similarity 24% melebihi batas 20% · perbaiki dokumen di Modul 1')
            ->assertSee('Pengajuan belum dapat dikirim. Lengkapi bagian yang kurang, lalu kembali ke halaman ini.');

        Livewire::withQueryParams(['simulasi' => 'gate-gagal'])
            ->actingAs($mhs)
            ->test(StudentSubmissionPage::class)
            ->assertSet('simulasi', 'gate-gagal')
            ->assertSee('Belum memenuhi')
            ->call('mintaKonfirmasi')
            ->assertSet('tampilkanKonfirmasi', false);
    });

    it('menampilkan pesan kesalahan dan tidak meneruskan pengajuan saat layanan Modul 1 gagal merespons (AC-F06.2-02)', function () {
        app()->instance(ReadinessService::class, new class implements ReadinessService
        {
            public function evaluate(int $groupId, int $stageId): GroupReadiness
            {
                throw new RuntimeException('Koneksi ke layanan kesiapan Modul 1 terputus.');
            }
        });

        $mhs = buatPenggunaUji(S::M1);
        $pdf = UploadedFile::fake()->create('proposal_taif1.pdf', 300, 'application/pdf');

        Livewire::actingAs($mhs)
            ->test(StudentSubmissionPage::class)
            ->assertSee(EligibilityGateService::SERVICE_ERROR_MESSAGE)
            ->set('berkasPengajuan', $pdf)
            ->call('submit')
            ->assertSee(EligibilityGateService::SERVICE_ERROR_MESSAGE);

        expect(app(SubmissionService::class)->findSubmission(1, S::STAGE_SEMPRO))->toBeNull();
    });

    it('menjalankan gate ulang dan mempertahankan riwayat penolakan saat diajukan ulang (AC-F06.2-03, AC-F06.5-03)', function () {
        $mhs = buatPenggunaUji(S::M1);
        $service = app(SubmissionService::class);

        // Siklus 1: mahasiswa mengajukan, lalu ditolak pembimbing dengan catatan wajib
        $service->submit(
            groupId: 1,
            stageId: S::STAGE_SEMPRO,
            user: $mhs,
            uploadedFile: UploadedFile::fake()->create('proposal_siklus1.pdf', 300, 'application/pdf'),
        );

        $service->reject(
            groupId: 1,
            stageId: S::STAGE_SEMPRO,
            actorName: S::userName(S::D1),
            note: 'Perbaiki rumusan masalah dan tambahkan matriks penelitian terdahulu.',
        );

        // Siklus 2: mahasiswa membuka halaman, melihat catatan penolakan, dan mengajukan ulang
        $pdfRevisi = UploadedFile::fake()->create('proposal_siklus2.pdf', 350, 'application/pdf');

        Livewire::actingAs($mhs)
            ->test(StudentSubmissionPage::class)
            ->assertSee('Ditolak · Perlu Perbaikan')
            ->assertSee('Perbaiki rumusan masalah dan tambahkan matriks penelitian terdahulu.')
            ->assertSee('Ajukan Ulang Seminar Proposal')
            ->set('berkasPengajuan', $pdfRevisi)
            ->set('catatanPengajuan', 'Rumusan masalah dan matriks penelitian sudah diperbaiki.')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSee('Pengajuan ulang Seminar Proposal berhasil dikirim (Siklus #2)')
            ->assertSee('Menunggu Dosen Pembimbing');

        $updated = $service->findSubmission(1, S::STAGE_SEMPRO);
        expect($updated)->not->toBeNull()
            ->and($updated->cycle)->toBe(2)
            ->and($updated->status)->toBe(SubmissionStatus::PendingSupervisor)
            ->and($updated->gateChecks)->toHaveCount(2)
            ->and($updated->files)->toHaveCount(2)
            ->and(collect($updated->history)->pluck('note')->implode(' '))
            ->toContain('Perbaiki rumusan masalah dan tambahkan matriks penelitian terdahulu.');
    });
});

it('tidak mengimpor kelas dari App\\Modules\\Modul1 di seluruh berkas Submissions', function () {
    $root = base_path('app/Modules/Modul2/Features/Submissions');
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));

    foreach ($iterator as $file) {
        if (! $file->isFile() || ! in_array($file->getExtension(), ['php', 'blade.php'], true)) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }
        }

        $contents = (string) file_get_contents($file->getPathname());
        expect($contents)->not->toContain('App\\Modules\\Modul1');
    }
});
