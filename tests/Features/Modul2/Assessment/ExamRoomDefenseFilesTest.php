<?php

declare(strict_types=1);

use App\Contracts\Modul1\Examiners\ExaminerAssignmentService;
use App\Contracts\Modul1\Fakes\SampleData as S;
use App\Contracts\Modul1\Files\FileAccessService;
use App\Contracts\Modul1\Files\FileAction;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul2\Features\Assessment\Livewire\ExamRoomPage;
use App\Modules\Modul2\Features\Assessment\Services\ExamDefenseFilesService;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionFileAccess;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionService;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionStore;
use App\Shared\Providers\Modul1ContractFallbackProvider;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Tests\Features\Modul2\Support\PengujiDitetapkan;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function (): void {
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
});

function akunUjiRuangBerkas(int $id, AccountType $type = AccountType::Lecturer): User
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

/** Kunci berkas sidang yang tampil di tab (AC-F08.1-01: dibaca dari DocumentReader Modul 1). @return list<string> */
function kunciBerkasSidang(int $viewerId, int $stageId = S::STAGE_SEMPRO, string $stageName = 'Seminar Proposal'): array
{
    $rows = app(ExamDefenseFilesService::class)->filesFor(app(GroupAccessGate::class)->summary(1), $stageId, $stageName, $viewerId);

    return array_map(static fn ($row): string => $row->key, $rows);
}

describe('otorisasi akses Ruang Ujian & tab Berkas sidang (F08.1)', function (): void {
    it('mengalihkan tamu ke halaman login', function (): void {
        $this->get(route('m2.exam-room.group', ['group' => 1]))->assertRedirect('/login');
        $this->get(route('m2.exam-room.show', ['schedule' => 1, 'simulasi' => 'berkas']))->assertRedirect('/login');
    });

    it('menolak pengguna selain dosen kelompok serta dosen dari kelompok lain (403)', function (): void {
        $this->withoutVite();

        $mhs = akunUjiRuangBerkas(S::M1, AccountType::Student);
        $koor = akunUjiRuangBerkas(S::K1, AccountType::Coordinator);
        $baaf = akunUjiRuangBerkas(S::B1, AccountType::Baaf);
        // S::D3 bukan pembimbing maupun penguji pada TAIF-1 (group 1).
        $dosenLuarKelompok = akunUjiRuangBerkas(S::D3, AccountType::Lecturer);

        $this->actingAs($mhs)->get(route('m2.exam-room.group', ['group' => 1]))->assertForbidden();
        $this->actingAs($koor)->get(route('m2.exam-room.group', ['group' => 1]))->assertForbidden();
        $this->actingAs($baaf)->get(route('m2.exam-room.group', ['group' => 1]))->assertForbidden();
        $this->actingAs($dosenLuarKelompok)->get(route('m2.exam-room.group', ['group' => 1]))->assertForbidden();
        $this->actingAs($dosenLuarKelompok)->get(route('m2.exam-room.show', ['schedule' => 1, 'simulasi' => 'berkas']))->assertForbidden();

        // Pastikan berkas pengajuan & dokumen kelompok TAIF-1 tidak dapat diakses dosen kelompok lain.
        $pdf = UploadedFile::fake()->createWithContent('Proposal_TAIF-1_Uji.pdf', "%PDF-1.4\n%%EOF");
        $record = PengujiDitetapkan::selama(fn () => app(SubmissionService::class)->submit(1, S::STAGE_SEMPRO, $mhs, $pdf));
        $uploadedFileId = $record->currentCycleFiles()[0]->fileId;

        $resolver = app(SubmissionFileAccess::class);
        expect($resolver->resolve($uploadedFileId, S::D2, FileAction::View))->toBeTrue()
            ->and($resolver->resolve($uploadedFileId, S::D3, FileAction::View))->toBeFalse();

        $fileAccess = app(FileAccessService::class);
        expect($fileAccess->canView(S::documentFileId(1, 1), S::D2))->toBeTrue()
            ->and($fileAccess->canView(S::documentFileId(1, 1), S::D3))->toBeFalse();
    });
});

describe('Kondisi 1 & Kondisi 2 pada tab Berkas sidang Ruang Ujian', function (): void {
    it('menampilkan Kondisi 1 (Belum Ada Pengajuan / Empty State) dengan badge Siap diajukan', function (): void {
        $this->withoutVite();
        $pembimbing2 = akunUjiRuangBerkas(S::D2);

        $this->actingAs($pembimbing2)
            ->get(route('m2.exam-room.group', ['group' => 1]))
            ->assertOk()
            ->assertSee('Ruang Ujian TAIF-1')
            ->assertSee('Pembimbing 2')
            ->assertSee('Siap diajukan')
            ->assertSeeInOrder(['Tahap Anda saat ini:', 'Ringkasan'])
            ->assertSee('Seminar Proposal · aktif')
            ->assertSee('Sidang TA-I')
            ->assertSee('Seminar Hasil')
            ->assertSee('Sidang TA-II')
            ->assertSee('Berkas sidang belum ada')
            ->assertSee('Mahasiswa TAIF-1 belum mengajukan Seminar Proposal.')
            ->assertSee('Ajukan Seminar Proposal');

        // Aksi pratinjau tidak dapat dijalankan bila mahasiswa belum mengajukan.
        Livewire::actingAs($pembimbing2)
            ->test(ExamRoomPage::class, ['groupId' => 1])
            ->call('bukaPratinjauBerkasSidang', 'proposal_ta')
            ->assertSet('pratinjauBerkasSidangKey', null)
            ->assertSee('Berkas sidang belum tersedia');

        expect(app(SubmissionStore::class)->examPreviewAuditLogs(1, S::STAGE_SEMPRO))->toBeEmpty();
    });

    it('menampilkan Kondisi 2 (berkas dari Modul 1, read-only), menaikkan counter hingga lengkap, menandai tab selesai (✓), dan mencatat audit trail', function (): void {
        $mhs = akunUjiRuangBerkas(S::M1, AccountType::Student);
        $pembimbing1 = akunUjiRuangBerkas(S::D1);
        $pembimbing2 = akunUjiRuangBerkas(S::D2);
        $penguji1 = akunUjiRuangBerkas(S::D3);

        // Tetapkan dewan penguji TAIF-1 lalu mahasiswa mengajukan Seminar Proposal.
        app(ExaminerAssignmentService::class)->assign(1, S::D3, S::D4, S::K1);
        PengujiDitetapkan::selama(fn () => app(SubmissionService::class)->submit(1, S::STAGE_SEMPRO, $mhs, null));

        $kunci = kunciBerkasSidang(S::D2);
        $total = count($kunci);
        expect($total)->toBeGreaterThan(1);

        // Jadwal sudah terbit (AC-F08.1-03): simulasi "berkas" meniru jadwal berstatus published.
        $lw = Livewire::actingAs($pembimbing2)
            ->test(ExamRoomPage::class, ['groupId' => 1])
            ->set('simulasi', 'berkas')
            ->assertSet('tab', 'berkas')
            ->assertSee('Pembimbing 2')
            ->assertSee('Menunggu Pembimbing')
            ->assertSee('Berkas sidang')
            ->assertSee('Pratinjau setiap berkas sebelum pelaksanaan. Tab ini bertanda ✓ setelah semua berkas dipratinjau.')
            ->assertSee("0/{$total} dipratinjau")
            // Daftar berasal dari checklist dokumen Modul 1 (FakeDocumentReader), bukan daftar tetap di Modul 2.
            ->assertSee('Proposal TA')
            ->assertSee('Lembar Bimbingan')
            ->assertSee('Laporan Similarity Turnitin (Proposal TA)')
            ->assertSee('Hasil Deteksi GenAI (Proposal TA)')
            ->assertDontSee('LA MoM Sempro')
            ->assertSee('Setiap pratinjau tercatat di audit trail. Penguji kelompok lain tidak dapat membuka berkas ini.')
            ->assertDontSee('Setujui Layak/Siap Maju')
            ->assertDontSee('Tolak pengajuan');

        // Pratinjau berkas pertama -> modal terbuka, counter menjadi 1/N, tercatat di audit trail.
        $lw->call('bukaPratinjauBerkasSidang', $kunci[0])
            ->assertSet('pratinjauBerkasSidangKey', $kunci[0])
            ->assertSee('Pratinjau Berkas Sidang · Seminar Proposal')
            ->assertSee('1/'.$total.' dipratinjau')
            ->call('tutupPratinjauBerkasSidang')
            ->assertSet('pratinjauBerkasSidangKey', null);

        $auditLogs = app(SubmissionStore::class)->examPreviewAuditLogs(1, S::STAGE_SEMPRO);
        expect($auditLogs)->toHaveCount(1)
            ->and($auditLogs[0]['userId'])->toBe(S::D2)
            ->and($auditLogs[0]['role'])->toBe('supervisor_2')
            ->and($auditLogs[0]['fileKey'])->toBe($kunci[0]);

        // Pratinjau sisanya hingga lengkap -> indikator tab Berkas sidang berubah menjadi selesai (✓).
        foreach (array_slice($kunci, 1) as $key) {
            $lw->call('bukaPratinjauBerkasSidang', $key);
        }

        $lw->assertSee("{$total}/{$total} dipratinjau")
            ->assertViewHas('status', fn (array $status): bool => ($status['berkas'] ?? null) === 'selesai');

        expect(app(SubmissionStore::class)->examPreviewAuditLogs(1, S::STAGE_SEMPRO))->toHaveCount($total);

        // Penguji 1 yang baru membuka Ruang Ujian memiliki counter pratinjau mandiri (0/N).
        Livewire::actingAs($penguji1)
            ->test(ExamRoomPage::class, ['groupId' => 1])
            ->set('simulasi', 'berkas')
            ->assertSee('Penguji 1 · Ketua Penguji')
            ->assertSee("0/{$total} dipratinjau");

        // Saat Pembimbing 1 menyetujui pengajuan, badge status di Ruang Ujian ikut mencerminkan status aktual.
        app(SubmissionService::class)->approveBySupervisor(1, S::STAGE_SEMPRO, $pembimbing1, [
            'proposal_ta' => 'setujui',
            'la_mom' => 'setujui',
            'surat_siap_maju' => 'setujui',
            'slide_presentasi' => 'setujui',
            'turnitin' => 'setujui',
            'genai' => 'setujui',
            'formulir_bimbingan' => 'setujui',
        ]);

        Livewire::actingAs($pembimbing2)
            ->test(ExamRoomPage::class, ['groupId' => 1])
            ->assertSee('Menunggu Koordinator');
    });

    it('Tandai semua pratinjau menandai seluruh berkas tersedia dan mencatat audit trail seperti pratinjau biasa', function (): void {
        $mhs = akunUjiRuangBerkas(S::M1, AccountType::Student);
        $pembimbing2 = akunUjiRuangBerkas(S::D2);

        app(ExaminerAssignmentService::class)->assign(1, S::D3, S::D4, S::K1);
        PengujiDitetapkan::selama(fn () => app(SubmissionService::class)->submit(1, S::STAGE_SEMPRO, $mhs, null));

        $total = count(kunciBerkasSidang(S::D2));

        $lw = Livewire::actingAs($pembimbing2)
            ->test(ExamRoomPage::class, ['groupId' => 1])
            ->set('simulasi', 'berkas')
            ->assertSee('Tandai semua pratinjau')
            ->call('bukaPratinjauBerkasSidang', kunciBerkasSidang(S::D2)[0])
            ->call('tutupPratinjauBerkasSidang')
            ->assertSee("1/{$total} dipratinjau")
            ->call('tandaiSemuaPratinjau')
            ->assertSee("{$total}/{$total} dipratinjau")
            ->assertDontSee('Tandai semua pratinjau')
            ->assertViewHas('status', fn (array $status): bool => ($status['berkas'] ?? null) === 'selesai');

        // Satu entri per berkas (yang pertama tidak dicatat ulang).
        expect(app(SubmissionStore::class)->examPreviewAuditLogs(1, S::STAGE_SEMPRO))->toHaveCount($total);
    });

    it('menampilkan berkas yang diunggah mahasiswa saat pengajuan di samping dokumen Modul 1', function (): void {
        $mhs = akunUjiRuangBerkas(S::M1, AccountType::Student);
        $pembimbing2 = akunUjiRuangBerkas(S::D2);

        app(ExaminerAssignmentService::class)->assign(1, S::D3, S::D4, S::K1);
        $pdf = UploadedFile::fake()->createWithContent('Proposal_Final_Kelompok1.pdf', "%PDF-1.4\n%%EOF");
        PengujiDitetapkan::selama(fn () => app(SubmissionService::class)->submit(1, S::STAGE_SEMPRO, $mhs, $pdf));

        Livewire::actingAs($pembimbing2)
            ->test(ExamRoomPage::class, ['groupId' => 1])
            ->set('simulasi', 'berkas')
            ->assertSee('Proposal_Final_Kelompok1.pdf')
            ->assertSee('Diunggah mahasiswa saat pengajuan')
            ->assertSee('Proposal TA');
    });

    it('mengunci tab Berkas sidang selama jadwal belum diterbitkan BAAF (AC-F08.1-03)', function (): void {
        $mhs = akunUjiRuangBerkas(S::M1, AccountType::Student);
        $pembimbing2 = akunUjiRuangBerkas(S::D2);

        app(ExaminerAssignmentService::class)->assign(1, S::D3, S::D4, S::K1);
        PengujiDitetapkan::selama(fn () => app(SubmissionService::class)->submit(1, S::STAGE_SEMPRO, $mhs, null));

        // Mahasiswa sudah mengajukan, tetapi tidak ada jadwal terbit: berkas tidak tampil dan tidak bisa dipratinjau.
        Livewire::actingAs($pembimbing2)
            ->test(ExamRoomPage::class, ['groupId' => 1])
            ->assertSee('Berkas sidang belum dapat dibuka')
            ->assertSee('setelah BAAF menerbitkan jadwal sidang')
            ->assertDontSee('dipratinjau')
            ->call('bukaPratinjauBerkasSidang', 'proposal_ta')
            ->assertSet('pratinjauBerkasSidangKey', null)
            ->assertSee('Berkas sidang belum dapat dibuka sebelum jadwal sidang diterbitkan BAAF.');

        expect(app(SubmissionStore::class)->examPreviewAuditLogs(1, S::STAGE_SEMPRO))->toBeEmpty();
    });

    it('hanya menganggap jadwal terbit bila statusnya published', function (): void {
        $layanan = app(ExamDefenseFilesService::class);

        expect($layanan->scheduleOpen('published'))->toBeTrue()
            ->and($layanan->scheduleOpen('venue_set'))->toBeFalse()
            ->and($layanan->scheduleOpen('drafted'))->toBeFalse()
            ->and($layanan->scheduleOpen(null))->toBeFalse()
            ->and($layanan->scheduleOpen(null, 'berkas'))->toBeTrue();
    });

    it('mendukung parameter URL ?simulasi=kosong dan ?simulasi=berkas untuk pengujian browser', function (): void {
        $this->withoutVite();
        $pembimbing2 = akunUjiRuangBerkas(S::D2);

        // Simulasi Kondisi 1 via /ruang-ujian/1?simulasi=kosong maupun /ruang-ujian/kelompok/1?simulasi=kosong
        $this->actingAs($pembimbing2)
            ->get(route('m2.exam-room.show', ['schedule' => 1, 'simulasi' => 'kosong']))
            ->assertOk()
            ->assertSee('Siap diajukan')
            ->assertSee('Berkas sidang belum ada');

        $this->actingAs($pembimbing2)
            ->get(route('m2.exam-room.group', ['group' => 1, 'simulasi' => 'kosong']))
            ->assertOk()
            ->assertSee('Siap diajukan')
            ->assertSee('Berkas sidang belum ada');

        // Simulasi Kondisi 2 via /ruang-ujian/1?simulasi=berkas maupun /ruang-ujian/kelompok/1?simulasi=berkas
        $this->actingAs($pembimbing2)
            ->get(route('m2.exam-room.show', ['schedule' => 1, 'simulasi' => 'berkas']))
            ->assertOk()
            ->assertSee('Menunggu Pembimbing')
            ->assertSee('Proposal TA')
            ->assertSee('dipratinjau')
            ->assertSee('Setiap pratinjau tercatat di audit trail.');

        $this->actingAs($pembimbing2)
            ->get(route('m2.exam-room.group', ['group' => 1, 'simulasi' => 'berkas']))
            ->assertOk()
            ->assertSee('Menunggu Pembimbing')
            ->assertSee('dipratinjau');
    });
});
