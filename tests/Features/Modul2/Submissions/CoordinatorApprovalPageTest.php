<?php

declare(strict_types=1);

use App\Contracts\Modul1\Fakes\FakeNotificationService;
use App\Contracts\Modul1\Fakes\SampleData as S;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\Dashboard\Services\MenuBadgeCounter;
use App\Modules\Modul2\Features\Submissions\Data\ApprovalStep;
use App\Modules\Modul2\Features\Submissions\Data\SubmissionStatus;
use App\Modules\Modul2\Features\Submissions\Livewire\CoordinatorApprovalPage;
use App\Modules\Modul2\Features\Submissions\Livewire\StudentSubmissionPage;
use App\Modules\Modul2\Features\Submissions\Services\CoordinatorApprovalService;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionService;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionStore;
use App\Shared\Providers\Modul1ContractFallbackProvider;
use App\Shared\Support\RequestMemo;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\PermissionRegistrar;
use Tests\Features\Modul2\Support\PengujiDitetapkan;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    config(['modul1.contracts' => 'fake']);
    // Hindari query tabel permissions & group_lecturers PostgreSQL pada sidebar saat pengujian tanpa database.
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

function buatAkunUjiKoordinator(int $id, AccountType $type = AccountType::Coordinator): User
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

/** Pengajuan Seminar Proposal TAIF-1 yang sudah disetujui Pembimbing 1 (status PendingCoordinator). */
function ajukanSampaiKoordinator(): void
{
    $service = app(SubmissionService::class);
    $service->submit(1, S::STAGE_SEMPRO, buatAkunUjiKoordinator(S::M1, AccountType::Student), null);

    $marks = [];
    foreach (['proposal_ta', 'la_mom', 'surat_siap_maju', 'slide_presentasi', 'turnitin', 'genai', 'formulir_bimbingan'] as $key) {
        $marks[$key] = 'setujui';
    }
    $service->approveBySupervisor(1, S::STAGE_SEMPRO, buatAkunUjiKoordinator(S::D1, AccountType::Lecturer), $marks);
}

describe('route & otorisasi halaman Approval Pengajuan Koordinator TA', function () {
    it('mengalihkan tamu ke halaman login', function () {
        $this->get(route('m2.submissions.queue'))->assertRedirect('/login');
    });

    it('menolak Mahasiswa dan BAAF (403) dan mengalihkan Dosen ke halaman Persetujuan Pembimbing', function () {
        $this->withoutVite();

        $this->actingAs(buatAkunUjiKoordinator(S::M1, AccountType::Student))
            ->get(route('m2.submissions.queue'))->assertForbidden();
        $this->actingAs(buatAkunUjiKoordinator(S::B1, AccountType::Baaf))
            ->get(route('m2.submissions.queue'))->assertForbidden();
        $this->actingAs(buatAkunUjiKoordinator(S::D1, AccountType::Lecturer))
            ->get(route('m2.submissions.queue'))->assertRedirect(route('m2.submissions.approvals'));
    });

    it('menolak komponen Livewire untuk peran selain Koordinator TA', function () {
        Livewire::actingAs(buatAkunUjiKoordinator(S::D1, AccountType::Lecturer))
            ->test(CoordinatorApprovalPage::class)
            ->assertForbidden();
    });

    it('menyembunyikan pengajuan kelompok di luar prodi yang dikoordinasi dan menolak membuka detailnya', function () {
        ajukanSampaiKoordinator();
        $koordinatorLain = buatAkunUjiKoordinator(202);

        Livewire::actingAs($koordinatorLain)
            ->test(CoordinatorApprovalPage::class)
            ->assertDontSee('TAIF-1')
            ->assertSee('Tidak ada pengajuan yang menunggu approval.')
            ->call('bukaDetail', 1, S::STAGE_SEMPRO)
            ->assertForbidden();
    });
});

describe('daftar antrean, detail 7 berkas, setujui, tolak bercatatan, & riwayat', function () {
    it('menampilkan header, 4 tab kegiatan, antrean kosong, dan riwayat kosong', function () {
        $this->withoutVite();

        $this->actingAs(buatAkunUjiKoordinator(S::K1))
            ->get(route('m2.submissions.queue'))
            ->assertOk()
            ->assertSee('Approval Pengajuan')
            ->assertSee('Approval akhir pengajuan seminar/sidang kelompok TA S1IF, dipisah per kegiatan asesmen.')
            ->assertSee('Seminar Proposal')
            ->assertSee('Sidang TA-I')
            ->assertSee('Seminar Hasil')
            ->assertSee('Sidang TA-II')
            ->assertSee('Menunggu approval · Seminar Proposal')
            ->assertSee('Pengajuan yang sudah disetujui pembimbing dan lolos verifikasi BAAF.')
            ->assertSee('Judul & anggota')
            ->assertSee('Lolos Pembimbing')
            ->assertSee('Tidak ada pengajuan yang menunggu approval.')
            ->assertSee('Riwayat approval · Seminar Proposal')
            ->assertSee('Pengajuan kegiatan ini yang sudah Anda proses. Klik Tinjau untuk melihat kembali.')
            ->assertSee('Belum ada riwayat.');
    });

    it('menampilkan antrean dengan badge jumlah, membuka detail 7 berkas, lalu menyetujui pengajuan', function () {
        ajukanSampaiKoordinator();
        $koordinator = buatAkunUjiKoordinator(S::K1);

        $lw = Livewire::actingAs($koordinator)
            ->test(CoordinatorApprovalPage::class)
            ->assertViewHas('countsByTab', fn (array $c): bool => $c['sempro'] === 1 && $c['ta2'] === 0)
            ->assertSee('TAIF-1')
            ->assertSee('Sistem Monitoring Kualitas Air')
            ->assertSee('Nadia Siregar, Kevin Situmorang, Clara Simanjuntak')
            ->assertSee('Pratinjau');

        $lw->call('bukaDetail', 1, S::STAGE_SEMPRO)
            ->assertSet('detailGroupId', 1)
            ->assertSee('Kembali ke daftar')
            ->assertSee('Menunggu Approval Koordinator')
            ->assertSee('Anggota kelompok')
            ->assertSee('Pembimbing 1')
            ->assertSee(S::userName(S::D1))
            ->assertSee('Pembimbing 2')
            ->assertSee('Lolos verifikasi BAAF')
            ->assertSee('Berkas pengajuan')
            ->assertSee('Buka setiap berkas, lalu tandai Lengkap atau Tidak lengkap.')
            ->assertSee('Proposal TA')
            ->assertSee('LA MoM Sempro')
            ->assertSee('Surat Pernyataan Siap Maju')
            ->assertSee('Slide Presentasi (EN)')
            ->assertSee('Hasil Turnitin (similarity)')
            ->assertSee('Hasil deteksi GenAI')
            ->assertSee('Formulir bimbingan TA-I')
            ->assertSee('Buka dan tandai setiap berkas (0/7).');

        // Modal pratinjau berkas ("Lihat").
        $lw->call('bukaPratinjauBerkas', 'turnitin')
            ->assertSee('Pratinjau Dokumen')
            ->call('tutupPratinjauBerkas')
            ->assertSet('pratinjauBerkasKey', null);

        // Belum semua berkas Lengkap: modal Setujui tidak terbuka.
        $lw->call('tandaiBerkas', 'proposal_ta', 'lengkap')
            ->assertSee('Buka dan tandai setiap berkas (1/7).')
            ->call('bukaModalSetujui')
            ->assertSet('modalKeputusan', null);

        $lw->call('tandaiSemuaLengkap')
            ->assertSee('Semua berkas sudah diperiksa.')
            ->call('bukaModalSetujui')
            ->assertSet('modalKeputusan', 'setujui')
            ->assertSee('Setujui pengajuan?')
            ->assertSee('Semua berkas ditandai lengkap.')
            ->assertSee('Ya, kirim')
            ->call('konfirmasiSetujui')
            ->assertSet('detailGroupId', null)
            ->assertSet('modalKeputusan', null)
            ->assertSee('Pengajuan TAIF-1 disetujui.')
            ->assertSee('Tidak ada pengajuan yang menunggu approval.')
            ->assertSee('Disetujui')
            ->assertSee('Tinjau');

        $record = app(SubmissionService::class)->findSubmission(1, S::STAGE_SEMPRO);
        expect($record?->status)->toBe(SubmissionStatus::Approved);

        /** @var FakeNotificationService $notif */
        $notif = app(NotificationService::class);
        expect($notif->sentTo(S::M1))->not->toBeEmpty();

        // Riwayat approval dapat ditinjau kembali.
        $history = app(CoordinatorApprovalService::class)->historyForTab($koordinator, 'sempro');
        expect($history)->toHaveCount(1)->and($history[0]->approved)->toBeTrue();

        $lw->call('bukaTinjauRiwayat', $history[0]->id)
            ->assertSee('Tinjau · TAIF-1 · Seminar Proposal')
            ->call('tutupTinjauRiwayat')
            ->assertSet('tinjauRiwayatId', null);
    });

    it('mewajibkan catatan saat menolak dan mengembalikan pengajuan ke mahasiswa', function () {
        ajukanSampaiKoordinator();
        $koordinator = buatAkunUjiKoordinator(S::K1);

        $lw = Livewire::actingAs($koordinator)
            ->test(CoordinatorApprovalPage::class)
            ->call('bukaDetail', 1, S::STAGE_SEMPRO)
            ->call('bukaModalTolak')
            ->assertSet('modalKeputusan', null) // belum ada berkas Tidak lengkap
            ->call('tandaiSemuaLengkap')
            ->call('tandaiBerkas', 'turnitin', 'tidak_lengkap')
            ->assertSee('1 berkas ditandai tidak lengkap. Catatan wajib diisi saat mengembalikan.');

        // Setujui tidak dapat dibuka bila ada berkas Tidak lengkap.
        $lw->call('bukaModalSetujui')->assertSet('modalKeputusan', null);

        $lw->call('bukaModalTolak')
            ->assertSet('modalKeputusan', 'tolak')
            ->assertSee('Tolak pengajuan?')
            ->assertSee('Berkas ditandai tidak lengkap:')
            ->assertSee('Hasil Turnitin (similarity)')
            ->assertSee('Catatan untuk mahasiswa')
            ->assertSee('Kembalikan');

        $lw->set('catatanPenolakan', '   ')
            ->call('konfirmasiTolak')
            ->assertHasErrors(['catatanPenolakan'])
            ->assertSee('Catatan untuk mahasiswa wajib diisi.');

        expect(app(SubmissionService::class)->findSubmission(1, S::STAGE_SEMPRO)?->status)
            ->toBe(SubmissionStatus::PendingCoordinator);

        $catatan = 'Hasil Turnitin yang diunggah hanya halaman ringkasan. Unggah laporan similarity lengkap, lalu ajukan ulang.';
        $lw->set('catatanPenolakan', $catatan)
            ->call('konfirmasiTolak')
            ->assertHasNoErrors()
            ->assertSet('detailGroupId', null)
            ->assertSee('Pengajuan TAIF-1 dikembalikan ke mahasiswa.')
            ->assertSee('Dikembalikan');

        $rejected = app(SubmissionService::class)->findSubmission(1, S::STAGE_SEMPRO);
        expect($rejected?->status)->toBe(SubmissionStatus::Rejected)
            ->and($rejected?->rejectedStep)->toBe(ApprovalStep::Coordinator)
            ->and($rejected?->rejectionNote)->toBe($catatan);

        $history = app(CoordinatorApprovalService::class)->historyForTab($koordinator, 'sempro');
        expect($history[0]->rejectedFileLabels)->toBe(['Hasil Turnitin (similarity)']);

        Livewire::actingAs(buatAkunUjiKoordinator(S::M1, AccountType::Student))
            ->test(StudentSubmissionPage::class)
            ->assertSee($catatan);
    });

    it('menolak persetujuan lewat service bila ada berkas yang belum ditandai Lengkap', function () {
        ajukanSampaiKoordinator();

        expect(fn () => app(CoordinatorApprovalService::class)
            ->approve(buatAkunUjiKoordinator(S::K1), 1, S::STAGE_SEMPRO, ['proposal_ta' => 'lengkap']))
            ->toThrow(ValidationException::class);

        expect(app(SubmissionService::class)->findSubmission(1, S::STAGE_SEMPRO)?->status)
            ->toBe(SubmissionStatus::PendingCoordinator);
    });

    it('memindahkan antrean per tab kegiatan', function () {
        $koordinator = buatAkunUjiKoordinator(S::K1);

        // Antrean contoh: TAIF-1 & TAIF-2 (Seminar Proposal) serta TAIF-4 (Sidang TA-II).
        expect(app(CoordinatorApprovalService::class)->ensureDemoQueue($koordinator))->toHaveCount(3);

        Livewire::actingAs($koordinator)
            ->test(CoordinatorApprovalPage::class)
            ->assertSee('TAIF-1')
            ->assertSee('TAIF-2')
            ->assertDontSee('TAIF-4')
            ->call('pilihTab', 'ta2')
            ->assertSet('tab', 'ta2')
            ->assertSee('Menunggu approval · Sidang TA-II')
            ->assertSee('TAIF-4')
            ->assertSee('Klasifikasi Citra Daun Kopi')
            ->call('pilihTab', 'ta1')
            ->assertSee('Menunggu approval · Sidang TA-I')
            ->assertSee('Tidak ada pengajuan yang menunggu approval.');
    });

    it('mendukung ?simulasi=antrean, ?simulasi=detail, dan ?simulasi=kosong untuk pengujian browser', function () {
        $this->withoutVite();
        $koordinator = buatAkunUjiKoordinator(S::K1);

        $this->actingAs($koordinator)
            ->get(route('m2.submissions.queue', ['simulasi' => 'antrean']))
            ->assertOk()
            ->assertSee('Menunggu approval · Seminar Proposal')
            ->assertSee('TAIF-1')
            ->assertSee('TAIF-2')
            ->assertSee('Pratinjau');

        $this->actingAs($koordinator)
            ->get(route('m2.submissions.queue', ['simulasi' => 'detail']))
            ->assertOk()
            ->assertSee('Kembali ke daftar')
            ->assertSee('Menunggu Approval Koordinator')
            ->assertSee('Berkas pengajuan')
            ->assertSee('Buka dan tandai setiap berkas (0/7).');

        $this->actingAs($koordinator)
            ->get(route('m2.submissions.queue', ['simulasi' => 'kosong']))
            ->assertOk()
            ->assertSee('Tidak ada pengajuan yang menunggu approval.')
            ->assertSee('Belum ada riwayat.');
    });
});

describe('lencana menu Approval Pengajuan (temuan demo M06, 10 Des 2026)', function () {
    it('menampilkan jumlah pengajuan yang menunggu approval Koordinator TA', function () {
        $koordinator = buatAkunUjiKoordinator(S::K1);
        $hitung = fn (): ?int => app(MenuBadgeCounter::class)->counts($koordinator, 'koordinator')['approval'] ?? null;

        expect(collect(config('modul1.menu.koordinator'))->firstWhere('label', 'Seminar & Sidang')['children'])
            ->toContain(['label' => 'Approval Pengajuan', 'route' => 'm2.submissions.queue', 'badge' => 'approval']);

        cache()->flush();
        expect($hitung())->toBe(0);

        ajukanSampaiKoordinator();
        cache()->flush();
        app()->forgetInstance(RequestMemo::class);
        expect($hitung())->toBe(1);
    });
});

it('menu Seminar & Sidang dosen berurutan Ringkasan Asesmen, Persetujuan, Anak Penguji, Anak Bimbingan, Jadwal', function () {
    $anak = collect(config('modul1.menu.dosen'))->firstWhere('label', 'Seminar & Sidang')['children'];

    expect(array_column($anak, 'label'))->toBe(['Ringkasan Asesmen', 'Persetujuan', 'Anak Penguji', 'Anak Bimbingan', 'Jadwal'])
        ->and(array_column($anak, 'route'))->not->toContain('m2.revisions.approvals');
});

describe('lencana sidebar langsung segar setelah aksi (temuan demo M06–M07)', function () {
    it('endpoint /menu/lencana mengembalikan angka terbaru tanpa memuat ulang halaman', function () {
        $this->withoutVite();
        $koordinator = buatAkunUjiKoordinator(S::K1);
        $this->withoutMiddleware(RoleMiddleware::class);

        cache()->flush();
        $awal = $this->actingAs($koordinator)->getJson(route('m1.menu.badges'))->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        expect($awal->json())->toHaveKey('m2.submissions.queue', 0)->toHaveKey('m2.schedules.index');

        // Pembimbing 1 menyetujui: lencana Approval Pengajuan langsung bertambah pada permintaan berikutnya.
        ajukanSampaiKoordinator();
        cache()->flush();
        app()->forgetInstance(RequestMemo::class);
        $sesudah = $this->actingAs($koordinator)->getJson(route('m1.menu.badges'))->assertOk()->json();
        expect($sesudah)->toHaveKey('m2.submissions.queue', 1)
            ->and($sesudah['grup:Seminar & Sidang'])->toBeGreaterThanOrEqual(1);
    });

    it('sidebar memasang penanda data-lencana dengan kunci yang sama dengan endpoint', function () {
        $this->withoutVite();
        $html = $this->actingAs(buatAkunUjiKoordinator(S::K1))->get(route('m2.submissions.queue'))->assertOk()->getContent();

        expect($html)->toContain('data-lencana="m2.submissions.queue"')
            ->toContain('data-lencana="grup:Seminar &amp; Sidang"')
            ->toContain('name="menu-lencana-url"');
    });

    it('menolak tamu membuka /menu/lencana', function () {
        $this->get(route('m1.menu.badges'))->assertRedirect('/login');
    });
});

it('temuan demo 28: pengajuan ulang setelah ditolak Koordinator kembali langsung ke Koordinator', function () {
    ajukanSampaiKoordinator();
    $service = app(SubmissionService::class);
    $service->reject(1, S::STAGE_SEMPRO, S::userName(S::K1), 'Unggah laporan similarity lengkap.');

    $ulang = $service->submit(1, S::STAGE_SEMPRO, buatAkunUjiKoordinator(S::M1, AccountType::Student), null, 'Sudah diperbaiki.');

    expect($ulang->status)->toBe(SubmissionStatus::PendingCoordinator)
        ->and($ulang->cycle)->toBe(2)
        ->and(collect($ulang->history)->last()->action)->toContain('Diteruskan ke Koordinator TA');

    Livewire::actingAs(buatAkunUjiKoordinator(S::K1))
        ->test(CoordinatorApprovalPage::class)
        ->call('bukaDetail', 1, S::STAGE_SEMPRO)
        ->assertSet('detailGroupId', 1);
});
