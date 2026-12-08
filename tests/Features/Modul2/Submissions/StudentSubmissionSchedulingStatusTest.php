<?php

declare(strict_types=1);

use App\Contracts\Modul1\Fakes\SampleData as S;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul2\Features\Submissions\Data\ApprovalStep;
use App\Modules\Modul2\Features\Submissions\Data\AssessmentSubmissionRecord;
use App\Modules\Modul2\Features\Submissions\Data\SubmissionHistoryEntry;
use App\Modules\Modul2\Features\Submissions\Data\SubmissionStatus;
use App\Modules\Modul2\Features\Submissions\Livewire\StudentSubmissionPage;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionStore;
use App\Shared\Providers\Modul1ContractFallbackProvider;
use Livewire\Livewire;
use Tests\TestCase;

// Status penjadwalan M07 di halaman Pengajuan Seminar/Sidang mahasiswa (HTML v6 #/m2/mhs-ajuan).
uses(TestCase::class);

beforeEach(function () {
    config(['modul1.contracts' => 'fake']);
    (new Modul1ContractFallbackProvider(app()))->boot();
    app(SubmissionStore::class)->clear();
});

function mahasiswaUjiM07(int $id = S::M1, AccountType $type = AccountType::Student): User
{
    return (new User)->forceFill([
        'id' => $id,
        'name' => S::userName($id),
        'username' => S::loginOf($id),
        'account_type' => $type,
        'study_program_id' => S::STUDY_PROGRAM_ID,
        'class' => $type === AccountType::Student ? 'IF-22' : null,
        'is_active' => true,
        'must_change_password' => false,
    ]);
}

describe('otorisasi', function () {
    it('mengalihkan tamu ke halaman login', function () {
        $this->get(route('m2.submissions.index', ['simulasi' => 'menunggu-jadwal']))->assertRedirect('/login');
    });

    it('menolak mahasiswa dari kelompok lain pada simulasi M07 (403)', function () {
        $this->withoutVite();

        $this->actingAs(mahasiswaUjiM07(S::M4))
            ->get(route('m2.submissions.group', ['group' => 1, 'simulasi' => 'menunggu-jadwal']))
            ->assertForbidden();
    });
});

describe('simulasi ?simulasi=menunggu-jadwal', function () {
    it('menampilkan status Menunggu Jadwal Koordinator untuk Seminar Proposal (bawaan)', function () {
        $this->withoutVite();

        $this->actingAs(mahasiswaUjiM07())
            ->get(route('m2.submissions.index', ['simulasi' => 'menunggu-jadwal']))
            ->assertOk()
            ->assertSee('Pengajuan Seminar/Sidang')
            ->assertSee('Ajukan seminar/sidang untuk tahap yang aktif, lalu pantau statusnya.')
            ->assertSeeInOrder(['Seminar Proposal · aktif', 'Sidang TA-I', 'Seminar Hasil', 'Sidang TA-II'])
            ->assertSee('Tahap aktif · TA-I · Ganjil 2026/2027')
            ->assertSee('Menunggu Jadwal Koordinator')
            ->assertSee('Jadwal pelaksanaan')
            ->assertSee('Belum dijadwalkan')
            ->assertSee('Pengajuan Seminar Proposal sedang diproses')
            ->assertSee('Anda akan menerima notifikasi setiap kali status berubah.')
            ->assertSee('Riwayat pengajuan')
            ->assertSeeInOrder(['Waktu', 'Oleh', 'Aksi', 'Catatan'])
            ->assertSeeInOrder([
                '7 Januari 2027 · 10.40 WIB', 'Sistem', 'Dosen penguji dari Modul 1',
                'Penguji 1 (Ketua Penguji): Samuel Pardede · Penguji 2: Jaya Santoso · ditetapkan Koordinator di Modul 1',
                '7 Januari 2027 · 10.40 WIB', 'Koordinator', 'Approval akhir', '—',
                '6 Januari 2027 · 10.05 WIB', 'Pembimbing', 'Menyetujui Layak/Siap Maju', 'Proposal layak maju sesuai hasil bimbingan.',
                '4 Januari 2027 · 09.12 WIB', 'Mahasiswa', 'Mengajukan Seminar Proposal', 'Berkas siap untuk diajukan',
            ])
            ->assertDontSee('Menetapkan jadwal')
            ->assertDontSee('Menunggu Ruang &amp; Zoom BAAF', false)
            ->assertDontSee('Pemeriksaan Otomatis Syarat Maju')
            ->assertDontSee('Berkas yang ikut diajukan');
    });

    it('menandai tahap sebelumnya selesai dan memakai semester tahap aktif', function (string $tahap, array $tabs, string $label, string $judul, string $waktuMahasiswa) {
        $this->withoutVite();

        $this->actingAs(mahasiswaUjiM07())
            ->get(route('m2.submissions.index', ['simulasi' => 'menunggu-jadwal', 'tahap' => $tahap]))
            ->assertOk()
            ->assertSeeInOrder($tabs)
            ->assertSee($label)
            ->assertSee('Menunggu Jadwal Koordinator')
            ->assertSee("Pengajuan {$judul} sedang diproses")
            ->assertSee("Mengajukan {$judul}")
            ->assertSee($waktuMahasiswa);
    })->with([
        'ta1' => ['ta1', ['Seminar Proposal · selesai', 'Sidang TA-I · aktif', 'Seminar Hasil', 'Sidang TA-II'], 'Tahap aktif · TA-I · Ganjil 2026/2027', 'Sidang TA-I', '8 Februari 2027 · 09.12 WIB'],
        'semhas' => ['semhas', ['Seminar Proposal · selesai', 'Sidang TA-I · selesai', 'Seminar Hasil · aktif', 'Sidang TA-II'], 'Tahap aktif · TA-II · Genap 2026/2027', 'Seminar Hasil', '19 April 2027 · 13.24 WIB'],
        'ta2' => ['ta2', ['Seminar Proposal · selesai', 'Sidang TA-I · selesai', 'Seminar Hasil · selesai', 'Sidang TA-II · aktif'], 'Tahap aktif · TA-II · Genap 2026/2027', 'Sidang TA-II', '31 Mei 2027 · 13.24 WIB'],
    ]);
});

describe('simulasi ?simulasi=menunggu-baaf', function () {
    it('menampilkan status Menunggu Ruang & Zoom BAAF beserta riwayat penetapan jadwal', function (string $tahap, string $judul, array $riwayatJadwal) {
        $this->withoutVite();

        $this->actingAs(mahasiswaUjiM07())
            ->get(route('m2.submissions.index', ['simulasi' => 'menunggu-baaf', 'tahap' => $tahap]))
            ->assertOk()
            ->assertSee('Menunggu Ruang & Zoom BAAF')
            ->assertSee('Belum dijadwalkan')
            ->assertSee("Pengajuan {$judul} sedang diproses")
            ->assertSeeInOrder([...$riwayatJadwal, 'Sistem', 'Dosen penguji dari Modul 1', 'Koordinator', 'Approval akhir', 'Pembimbing', 'Mahasiswa'])
            ->assertDontSee('Menunggu Jadwal Koordinator');
    })->with([
        'sempro' => ['sempro', 'Seminar Proposal', ['8 Januari 2027 · 11.18 WIB', 'Koordinator', 'Menetapkan jadwal', 'Selasa, 12 Januari 2027 · 13.00–15.00 WIB']],
        'ta1' => ['ta1', 'Sidang TA-I', ['12 Februari 2027 · 11.18 WIB', 'Koordinator', 'Menetapkan jadwal', 'Selasa, 16 Februari 2027 · 13.00–15.00 WIB']],
        'semhas' => ['semhas', 'Seminar Hasil', ['23 April 2027 · 11.18 WIB', 'Koordinator', 'Menetapkan jadwal', 'Selasa, 27 April 2027 · 13.00–15.00 WIB']],
        'ta2' => ['ta2', 'Sidang TA-II', ['4 Juni 2027 · 11.18 WIB', 'Koordinator', 'Menetapkan jadwal', 'Selasa, 15 Juni 2027 · 13.00–15.00 WIB']],
    ]);

    it('dapat berpindah ke tab tahap selesai dan kembali ke tahap aktif', function () {
        Livewire::withQueryParams(['simulasi' => 'menunggu-baaf', 'tahap' => 'ta1'])
            ->actingAs(mahasiswaUjiM07())
            ->test(StudentSubmissionPage::class)
            ->assertSee('Menunggu Ruang & Zoom BAAF')
            ->call('selectStage', 9001)
            ->assertSee('Seminar Proposal telah diselesaikan')
            ->assertDontSee('Menetapkan jadwal')
            ->call('selectStage', 9002)
            ->assertSee('Pengajuan Sidang TA-I sedang diproses')
            ->assertSee('Menetapkan jadwal');
    });
});

describe('status penjadwalan dari pengajuan asli', function () {
    it('menampilkan Menunggu Jadwal Koordinator setelah approval akhir Koordinator TA', function () {
        $diajukan = new DateTimeImmutable('2027-01-04 02:12:00 UTC');
        $disetujui = new DateTimeImmutable('2027-01-07 03:40:00 UTC');

        app(SubmissionStore::class)->save(new AssessmentSubmissionRecord(
            id: 5001,
            groupId: 1,
            stageId: S::STAGE_SEMPRO,
            attemptNo: 1,
            cycle: 1,
            status: SubmissionStatus::Approved,
            approvalChain: [ApprovalStep::Supervisor, ApprovalStep::Coordinator],
            submittedBy: S::M1,
            submittedByName: S::userName(S::M1),
            submittedAt: $diajukan,
            history: [
                new SubmissionHistoryEntry(1, S::userName(S::M1), 'Mahasiswa', 'Mengirim pengajuan Seminar Proposal', 'info', $diajukan),
                new SubmissionHistoryEntry(1, 'Koordinator TA IF', 'Koordinator TA', 'Pengajuan Seminar Proposal disetujui Koordinator TA', 'success', $disetujui),
            ],
        ));

        Livewire::actingAs(mahasiswaUjiM07())
            ->test(StudentSubmissionPage::class)
            ->assertSee('Seminar Proposal · aktif')
            ->assertSee('Menunggu Jadwal Koordinator')
            ->assertSee('Pengajuan Seminar Proposal sedang diproses')
            ->assertSee('Anda akan menerima notifikasi setiap kali status berubah.')
            ->assertSee('Belum dijadwalkan')
            ->assertSeeInOrder(['Pengajuan Seminar Proposal disetujui Koordinator TA', 'Mengirim pengajuan Seminar Proposal'])
            ->assertDontSee('Disetujui · Siap Dijadwalkan')
            ->assertDontSee('Pemeriksaan Otomatis Syarat Maju');
    });
});
