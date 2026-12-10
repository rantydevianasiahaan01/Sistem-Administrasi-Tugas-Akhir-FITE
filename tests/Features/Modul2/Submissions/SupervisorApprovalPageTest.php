<?php

declare(strict_types=1);

use App\Contracts\Modul1\Fakes\FakeNotificationService;
use App\Contracts\Modul1\Fakes\SampleData as S;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul2\Features\Submissions\Data\AssessmentSubmissionRecord;
use App\Modules\Modul2\Features\Submissions\Data\SubmissionStatus;
use App\Modules\Modul2\Features\Submissions\Livewire\StudentSubmissionPage;
use App\Modules\Modul2\Features\Submissions\Livewire\SupervisorApprovalPage;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionService;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionStore;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionWorkflow;
use App\Shared\Providers\Modul1ContractFallbackProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Tests\Features\Modul2\Support\PengujiDitetapkan;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    config(['modul1.contracts' => 'fake']);
    // Hindari query tabel permissions & group_lecturers PostgreSQL pada bottom-nav saat pengujian tanpa database.
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    cache()->forever(config('permission.cache.key', 'spatie.permission.cache'), [
        'alias' => [],
        'roles' => [],
        'permissions' => [],
    ]);
    Gate::before(static fn ($user, string $ability): ?bool => $ability === 'viewExaminedGroups' ? false : null);
    (new Modul1ContractFallbackProvider(app()))->boot();
    app(SubmissionStore::class)->clear();
    PengujiDitetapkan::pasang();
});

function buatAkunUjiPersetujuan(int $id, AccountType $type = AccountType::Lecturer): User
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

describe('route & otorisasi halaman Persetujuan Pembimbing 1 (AC-F06.3-04, AC-F06.6-03)', function () {
    it('mengalihkan tamu ke halaman login', function () {
        $this->get(route('m2.submissions.approvals'))->assertRedirect('/login');
    });

    it('menolak pengguna selain Dosen membuka halaman persetujuan pembimbing (403)', function () {
        $this->withoutVite();

        $mhs = buatAkunUjiPersetujuan(S::M1, AccountType::Student);
        $koor = buatAkunUjiPersetujuan(S::K1, AccountType::Coordinator);
        $baaf = buatAkunUjiPersetujuan(S::B1, AccountType::Baaf);

        $this->actingAs($mhs)->get(route('m2.submissions.approvals'))->assertForbidden();
        $this->actingAs($koor)->get(route('m2.submissions.approvals'))->assertForbidden();
        $this->actingAs($baaf)->get(route('m2.submissions.approvals'))->assertForbidden();
    });

    it('menolak dosen yang bukan Pembimbing 1 membuka detail pengajuan kelompok (403, AC-F06.3-04)', function () {
        $this->withoutVite();

        $mhs = buatAkunUjiPersetujuan(S::M1, AccountType::Student);
        app(SubmissionService::class)->submit(1, S::STAGE_SEMPRO, $mhs, null);

        // D3 bukan pembimbing TAIF-1; D2 adalah Pembimbing 2 (bukan Pembimbing 1) TAIF-1.
        $dosenBukanPembimbing = buatAkunUjiPersetujuan(S::D3);
        $pembimbingPendamping = buatAkunUjiPersetujuan(S::D2);

        $this->actingAs($dosenBukanPembimbing)
            ->get(route('m2.submissions.approvals', ['kelompok' => 1]))
            ->assertForbidden();

        Livewire::actingAs($pembimbingPendamping)
            ->test(SupervisorApprovalPage::class)
            ->assertDontSee('TAIF-1')
            ->call('bukaDetail', 1, S::STAGE_SEMPRO)
            ->assertForbidden();
    });
});

describe('tampilan antrean, detail 7 berkas, setujui, tolak bercatatan, & riwayat (F06.3, F06.5, F06.6)', function () {
    it('menampilkan state antrean kosong, riwayat kosong, dan sub-tab placeholder', function () {
        $this->withoutVite();
        $pembimbing1 = buatAkunUjiPersetujuan(S::D1);

        $this->actingAs($pembimbing1)
            ->get(route('m2.submissions.approvals'))
            ->assertOk()
            ->assertSee('Persetujuan')
            ->assertSee('Seminar Proposal')
            ->assertSee('Sidang TA-I')
            ->assertSee('Seminar Hasil')
            ->assertSee('Sidang TA-II')
            ->assertSee('Layak / Siap Maju')
            ->assertSee('Tidak ada antrean saat ini.')
            ->assertSee('Belum ada riwayat.');

        Livewire::actingAs($pembimbing1)
            ->test(SupervisorApprovalPage::class)
            ->call('pilihSubTab', 'revisi')
            ->assertSet('activeTab', 'revisi')
            ->assertSee('Kelompok yang sudah mengirim revisi kegiatan ini untuk Anda periksa.')
            ->call('pilihSubTab', 'artefak')
            ->assertSet('activeTab', 'artefak')
            ->assertSee('Artefak akhir diajukan setelah Sidang TA-II selesai.');
    });

    it('menampilkan antrean TAIF-1, detail 7 berkas, menyetujui Layak/Siap Maju, dan memindahkan ke Riwayat (AC-F06.3-01, AC-F06.3-02)', function () {
        $mhs = buatAkunUjiPersetujuan(S::M1, AccountType::Student);
        $pembimbing1 = buatAkunUjiPersetujuan(S::D1);

        app(SubmissionService::class)->submit(1, S::STAGE_SEMPRO, $mhs, null);

        $lw = Livewire::actingAs($pembimbing1)
            ->test(SupervisorApprovalPage::class)
            ->assertSee('Layak / Siap Maju (1)')
            ->assertSee('TAIF-1')
            ->assertSee('Sistem Monitoring Kualitas Air')
            ->assertSee('Pratinjau');

        // Buka tampilan detail periksa berkas
        $lw->call('bukaDetail', 1, S::STAGE_SEMPRO)
            ->assertSet('detailGroupId', 1)
            ->assertSee('Kembali ke daftar')
            ->assertSee('Menunggu Pembimbing')
            ->assertSee('Nadia Siregar')
            ->assertSee('Kevin Situmorang')
            ->assertSee('Clara Simanjuntak')
            ->assertSee('Proposal TA')
            ->assertSee('LA MoM Sempro')
            ->assertSee('Surat Pernyataan Siap Maju')
            ->assertSee('Slide Presentasi (EN)')
            ->assertSee('Hasil Turnitin (similarity)')
            ->assertSee('Hasil deteksi GenAI')
            ->assertSee('Formulir bimbingan TA-I')
            ->assertSee('Buka dan tandai setiap berkas (0/7).');

        // Uji modal pratinjau berkas ("Lihat")
        $lw->call('bukaPratinjauBerkas', 'proposal_ta')
            ->assertSet('pratinjauBerkasKey', 'proposal_ta')
            ->assertSee('Pratinjau Dokumen')
            ->call('tutupPratinjauBerkas')
            ->assertSet('pratinjauBerkasKey', null);

        // Sebelum semua 7 berkas ditandai, modal setujui tidak terbuka
        $lw->call('bukaModalSetujui')->assertSet('modalKeputusan', null);

        // Klik "Tandai semua setujui" -> buka modal -> konfirmasi "Ya, kirim"
        $lw->call('tandaiSemuaSetujui')
            ->assertSee('Semua berkas sudah diperiksa.')
            ->call('bukaModalSetujui')
            ->assertSet('modalKeputusan', 'setujui')
            ->assertSee('Setujui Layak/Siap Maju?')
            ->assertSee('Semua berkas ditandai disetujui.')
            ->call('konfirmasiSetujui')
            ->assertSet('detailGroupId', null)
            ->assertSet('modalKeputusan', null)
            ->assertSee('Tidak ada antrean saat ini.')
            ->assertSee('Disetujui')
            ->assertSee('Tinjau');

        // Status pengajuan diteruskan ke Koordinator TA (AC-F06.3-02)
        $updated = app(SubmissionService::class)->findSubmission(1, S::STAGE_SEMPRO);
        expect($updated?->status)->toBe(SubmissionStatus::PendingCoordinator);

        // Notifikasi terkirim ke mahasiswa & Koordinator TA
        /** @var FakeNotificationService $notif */
        $notif = app(NotificationService::class);
        expect($notif->sentTo(S::M1))->not->toBeEmpty()
            ->and($notif->sentTo(S::K1))->not->toBeEmpty();

        // Buka modal Tinjau dari tabel Riwayat
        $history = app(SubmissionService::class)->supervisorHistoryForStage($pembimbing1, S::STAGE_SEMPRO);
        expect($history)->toHaveCount(1);

        $lw->call('bukaTinjauRiwayat', $history[0]->id)
            ->assertSet('tinjauRiwayatId', $history[0]->id)
            ->assertSee('Tinjau · TAIF-1 · Seminar Proposal')
            ->call('tutupTinjauRiwayat')
            ->assertSet('tinjauRiwayatId', null);
    });

    it('mewajibkan catatan saat menolak berkas dan memindahkan pengajuan ditolak ke Riwayat (AC-F06.3-03, AC-F06.5-01, AC-F06.5-02)', function () {
        $mhs = buatAkunUjiPersetujuan(S::M1, AccountType::Student);
        $pembimbing1 = buatAkunUjiPersetujuan(S::D1);

        app(SubmissionService::class)->submit(1, S::STAGE_SEMPRO, $mhs, null);

        $lw = Livewire::actingAs($pembimbing1)
            ->test(SupervisorApprovalPage::class)
            ->call('bukaDetail', 1, S::STAGE_SEMPRO)
            ->call('tandaiSemuaSetujui')
            ->call('tandaiBerkas', 'proposal_ta', 'tolak')
            ->assertSee('1 berkas ditandai tolak. Catatan wajib diisi saat mengembalikan.')
            ->call('bukaModalTolak')
            ->assertSet('modalKeputusan', 'tolak')
            ->assertSee('Tolak pengajuan?')
            ->assertSee('Proposal TA');

        // Catatan kosong wajib ditolak & pengajuan tidak berubah (AC-F06.5-01)
        $lw->set('catatanPenolakan', '   ')
            ->call('konfirmasiTolak')
            ->assertHasErrors(['catatanPenolakan']);

        expect(app(SubmissionService::class)->findSubmission(1, S::STAGE_SEMPRO)?->status)
            ->toBe(SubmissionStatus::PendingSupervisor);

        // Isi catatan wajib lalu klik Kembalikan
        $catatan = 'Bab 3 belum menjelaskan skema evaluasi precision@5 dan nDCG@10 serta pembagian data uji.';
        $lw->set('catatanPenolakan', $catatan)
            ->call('konfirmasiTolak')
            ->assertHasNoErrors()
            ->assertSet('detailGroupId', null)
            ->assertSet('modalKeputusan', null)
            ->assertSee('Tidak ada antrean saat ini.')
            ->assertSee('Ditolak')
            ->assertSee('Tinjau');

        $rejected = app(SubmissionService::class)->findSubmission(1, S::STAGE_SEMPRO);
        expect($rejected?->status)->toBe(SubmissionStatus::Rejected)
            ->and($rejected?->rejectionNote)->toBe($catatan);

        // Mahasiswa melihat penolak, tanggal, dan catatan penolakan (AC-F06.5-02)
        Livewire::actingAs($mhs)
            ->test(StudentSubmissionPage::class)
            ->assertSee('Ditolak · Perlu Perbaikan')
            ->assertSee($catatan);
    });

    it('mendukung parameter URL ?simulasi=antrean, ?simulasi=detail, dan ?simulasi=kosong untuk pengujian browser', function () {
        $this->withoutVite();
        $pembimbing1 = buatAkunUjiPersetujuan(S::D1);

        $this->actingAs($pembimbing1)
            ->get(route('m2.submissions.approvals', ['simulasi' => 'antrean']))
            ->assertOk()
            ->assertSee('Layak / Siap Maju (1)')
            ->assertSee('TAIF-1')
            ->assertSee('Pratinjau');

        $this->actingAs($pembimbing1)
            ->get(route('m2.submissions.approvals', ['simulasi' => 'detail']))
            ->assertOk()
            ->assertSee('Kembali ke daftar')
            ->assertSee('Berkas pengajuan')
            ->assertSee('Buka dan tandai setiap berkas (0/7).');

        $this->actingAs($pembimbing1)
            ->get(route('m2.submissions.approvals', ['simulasi' => 'kosong']))
            ->assertOk()
            ->assertSee('Tidak ada antrean saat ini.');
    });

    it('memajukan status pengajuan melalui SubmissionWorkflow::approve secara berurutan', function () {
        $workflow = new SubmissionWorkflow;

        $t1 = $workflow->approve(SubmissionStatus::PendingSupervisor);
        expect($t1->to)->toBe(SubmissionStatus::PendingCoordinator);

        $t2 = $workflow->approve(SubmissionStatus::PendingCoordinator);
        expect($t2->to)->toBe(SubmissionStatus::Approved);
    });

    it('menyimpan data pengajuan dan riwayat pembimbing sebagai JSON murni serta mengabaikan entri cache non-string lama', function () {
        $originalEnv = app()->environment();
        app()->detectEnvironment(static fn (): string => 'local');

        try {
            $store = app(SubmissionStore::class);
            $store->clear();

            // Simulasikan entri non-string / objek tidak valid di file cache lalu pastikan find() tidak melempar TypeError.
            Cache::store('file')->forever('modul2.submissions.records.v2', (object) ['legacy' => true]);
            expect($store->find(1, S::STAGE_SEMPRO))->toBeNull();

            $mhs = buatAkunUjiPersetujuan(S::M1, AccountType::Student);
            $pembimbing1 = buatAkunUjiPersetujuan(S::D1);

            app(SubmissionService::class)->submit(1, S::STAGE_SEMPRO, $mhs, null, 'Catatan uji JSON');

            $rawRecords = Cache::store('file')->get('modul2.submissions.records.v2');
            expect($rawRecords)->toBeString();

            $rehydrated = (new SubmissionStore)->find(1, S::STAGE_SEMPRO);
            expect($rehydrated)->not->toBeNull()
                ->and($rehydrated?->status)->toBe(SubmissionStatus::PendingSupervisor)
                ->and($rehydrated?->note)->toBe('Catatan uji JSON');

            app(SubmissionService::class)->approveBySupervisor(1, S::STAGE_SEMPRO, $pembimbing1, [
                'proposal_ta' => 'setujui',
                'la_mom' => 'setujui',
                'surat_siap_maju' => 'setujui',
                'slide_presentasi' => 'setujui',
                'turnitin' => 'setujui',
                'genai' => 'setujui',
                'formulir_bimbingan' => 'setujui',
            ]);

            $decisions = (new SubmissionStore)->supervisorDecisionsFor(S::D1, S::STAGE_SEMPRO);
            expect($decisions)->toHaveCount(1)
                ->and($decisions[0]->approved)->toBeTrue();

            $store->clear();
        } finally {
            app()->detectEnvironment(static fn (): string => (string) $originalEnv);
        }
    });
});

describe('tab tahap Persetujuan hanya terbuka bila ada pengajuan (temuan demo M06 no. 4)', function () {
    it('Pembimbing 1 TAIF-4 (tahap Sidang TA-II) tidak melihat tab Sidang TA-II sebelum ada pengajuan', function () {
        $andreas = buatAkunUjiPersetujuan(S::D2);
        $tahap = fn (): array => collect(app(SubmissionService::class)->supervisorStages($andreas))->mapWithKeys(fn ($s) => [$s->name => $s->state])->all();

        expect($tahap())->toMatchArray(['Seminar Proposal' => 'active', 'Sidang TA-II' => 'locked']);

        // Begitu TAIF-4 mengajukan Sidang TA-II, tab itu terbuka.
        app(SubmissionStore::class)->save(new AssessmentSubmissionRecord(
            id: 1001, groupId: 4, stageId: S::STAGE_SIDANG, attemptNo: 1, cycle: 1, status: SubmissionStatus::PendingSupervisor,
            approvalChain: [], submittedBy: S::M1, submittedByName: 'Mahasiswa', submittedAt: new DateTimeImmutable,
        ));

        expect($tahap())->toMatchArray(['Seminar Proposal' => 'active', 'Sidang TA-II' => 'active']);
    });
});
