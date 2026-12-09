<?php

declare(strict_types=1);

use App\Contracts\Modul1\Examiners\ExaminerAssignmentService;
use App\Contracts\Modul1\Fakes\SampleData as S;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul2\Features\Assessment\Livewire\ExaminedGroupsPage;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionService;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionStore;
use App\Shared\Providers\Modul1ContractFallbackProvider;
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

function akunUjiAnakPenguji(int $id, AccountType $type = AccountType::Lecturer, bool $active = true): User
{
    return (new User)->forceFill([
        'id' => $id,
        'name' => S::userName($id),
        'username' => S::loginOf($id),
        'account_type' => $type,
        'study_program_id' => $type === AccountType::Baaf ? null : S::STUDY_PROGRAM_ID,
        'class' => $type === AccountType::Student ? 'IF-22' : null,
        'is_active' => $active,
        'must_change_password' => false,
    ]);
}

describe('route & otorisasi halaman Anak Penguji', function (): void {
    it('mengalihkan tamu ke halaman login', function (): void {
        $this->get(route('m2.examination.index'))->assertRedirect('/login');
    });

    it('menolak pengguna selain Dosen aktif membuka halaman Anak Penguji (403)', function (): void {
        $this->withoutVite();

        $mhs = akunUjiAnakPenguji(S::M1, AccountType::Student);
        $koor = akunUjiAnakPenguji(S::K1, AccountType::Coordinator);
        $baaf = akunUjiAnakPenguji(S::B1, AccountType::Baaf);
        $dosenNonaktif = akunUjiAnakPenguji(S::D3, AccountType::Lecturer, false);

        $this->actingAs($mhs)->get(route('m2.examination.index'))->assertForbidden();
        $this->actingAs($koor)->get(route('m2.examination.index'))->assertForbidden();
        $this->actingAs($baaf)->get(route('m2.examination.index'))->assertForbidden();

        Livewire::actingAs($dosenNonaktif)
            ->test(ExaminedGroupsPage::class)
            ->assertForbidden();
    });
});

describe('tampilan tabel Anak Penguji, Empty State, isolasi dosen, & simulasi browser', function (): void {
    it('menampilkan Empty State untuk dosen yang belum memiliki kelompok penguji dan tidak menampilkan kelompok bimbingan', function (): void {
        $this->withoutVite();
        // S::D1 hanya pembimbing (Pembimbing 1 TAIF-1..3, Pembimbing 2 TAIF-4), bukan penguji.
        $dosenTanpaUji = akunUjiAnakPenguji(S::D1);

        $this->actingAs($dosenTanpaUji)
            ->get(route('m2.examination.index'))
            ->assertOk()
            ->assertSee('Anak Penguji')
            ->assertSee('Kelompok tempat Anda ditetapkan sebagai penguji oleh Koordinator (Modul 1 › Kelompok › Penguji). Berkas hanya terbuka untuk kelompok yang dijadwalkan untuk Anda.')
            ->assertSee('Kelompok')
            ->assertSee('Judul & anggota')
            ->assertSee('Belum ada kelompok yang Anda uji')
            ->assertDontSee('TAIF-1')
            ->assertDontSee('TAIF-4');
    });

    it('hanya menampilkan kelompok tempat dosen yang login ditetapkan sebagai Penguji 1 atau Penguji 2 dan menjaga isolasi berkas M06 sebelum dijadwalkan', function (): void {
        $this->withoutVite();

        $penguji1 = akunUjiAnakPenguji(S::D3);
        $penguji2 = akunUjiAnakPenguji(S::D4);
        $pembimbingSaja = akunUjiAnakPenguji(S::D1);
        $mhsTaif1 = akunUjiAnakPenguji(S::M1, AccountType::Student);

        // Awalnya S::D3 & S::D4 hanya menjadi penguji pada TAIF-4 (group 4, belum memiliki jadwal terbit).
        $this->actingAs($penguji1)
            ->get(route('m2.examination.index'))
            ->assertOk()
            ->assertSee('Kelompok')
            ->assertSee('Judul & anggota')
            ->assertSee('Peran Anda')
            ->assertSee('Jadwal')
            ->assertSee('TAIF-4')
            ->assertSee('Klasifikasi Citra Daun Kopi')
            ->assertSee('Rafael Sinaga, Tiur Simbolon')
            ->assertSee('Penguji 1 · Ketua Penguji')
            ->assertSee('Menunggu jadwal')
            ->assertDontSee('Buka ruang')
            ->assertDontSee('TAIF-1')
            ->assertDontSee('TAIF-2');

        Livewire::actingAs($penguji2)
            ->test(ExaminedGroupsPage::class)
            ->assertSee('TAIF-4')
            ->assertSee('Penguji 2 (Anggota)')
            ->assertSee('Menunggu jadwal')
            ->assertDontSee('Buka ruang');

        // Tetapkan S::D3 & S::D4 sebagai penguji TAIF-1 dan mahasiswa TAIF-1 mengajukan Seminar Proposal (M06, belum dijadwalkan).
        app(ExaminerAssignmentService::class)->assign(1, S::D3, S::D4, S::K1);
        PengujiDitetapkan::selama(fn () => app(SubmissionService::class)->submit(1, S::STAGE_SEMPRO, $mhsTaif1, null));

        Livewire::actingAs($penguji1)
            ->test(ExaminedGroupsPage::class)
            ->assertSeeInOrder(['TAIF-1', 'TAIF-4'])
            ->assertSee('Sistem Monitoring Kualitas Air')
            ->assertSee('Nadia Siregar, Kevin Situmorang, Clara Simanjuntak')
            ->assertSee('Seminar Proposal · Menunggu Pembimbing')
            ->assertDontSee('Buka ruang');

        // Penguji 2 melihat badge Penguji 2 (Anggota) pada TAIF-1 yang baru mengajukan, tanpa akses berkas Ruang Ujian terbuka.
        Livewire::actingAs($penguji2)
            ->test(ExaminedGroupsPage::class)
            ->assertSeeInOrder(['TAIF-1', 'TAIF-4'])
            ->assertSee('Penguji 2 (Anggota)')
            ->assertSee('Seminar Proposal · Menunggu Pembimbing')
            ->assertSee('Menunggu jadwal')
            ->assertDontSee('Buka ruang')
            ->assertDontSee(route('m2.exam-room.group', ['group' => 1]));

        // Dosen lain (S::D1) tetap tidak melihat kelompok penguji milik S::D3 & S::D4.
        Livewire::actingAs($pembimbingSaja)
            ->test(ExaminedGroupsPage::class)
            ->assertSee('Belum ada kelompok yang Anda uji')
            ->assertDontSee('TAIF-1')
            ->assertDontSee('TAIF-4');
    });

    it('mendukung parameter URL ?simulasi=penguji2, ?simulasi=contoh, ?simulasi=terisi, dan ?simulasi=kosong untuk pengujian browser', function (): void {
        $this->withoutVite();
        $penguji1 = akunUjiAnakPenguji(S::D3);
        $penguji2 = akunUjiAnakPenguji(S::D4);

        // ?simulasi=penguji2 -> persis mengikuti screenshot Mahasiswa sedang mengajukan.png (TAIF-7 & TAIF-8 sebagai Penguji 2 (Anggota))
        $this->actingAs($penguji2)
            ->get(route('m2.examination.index', ['simulasi' => 'penguji2']))
            ->assertOk()
            ->assertSee('Judul & anggota')
            ->assertSeeInOrder([
                'TAIF-7',
                'Klasifikasi Berita Hoaks Berbahasa Batak Toba',
                'Andreas Simbolon, Maria Hutabarat',
                'Penguji 2 (Anggota)',
                'Selasa, 12 Jan 2027 · 08.00–10.00 WIB · GD421',
                'Seminar Proposal · Terjadwal',
                'Data contoh',
                'TAIF-8',
                'Prediksi Hasil Panen Padi Berbasis Data Cuaca',
                'Kevin Situmorang, Ruth Gultom',
                'Penguji 2 (Anggota)',
                'Senin, 11 Jan 2027 · 10.00–12.00 WIB · GD422',
                'Seminar Proposal · Terjadwal',
                'Data contoh',
            ])
            ->assertDontSee('Buka ruang');

        // ?simulasi=contoh -> persis mengikuti screenshot referensi TAIF-7 (Data contoh)
        $this->actingAs($penguji1)
            ->get(route('m2.examination.index', ['simulasi' => 'contoh']))
            ->assertOk()
            ->assertSee('TAIF-7')
            ->assertSee('Klasifikasi Berita Hoaks Berbahasa Batak Toba')
            ->assertSee('Andreas Simbolon, Maria Hutabarat')
            ->assertSee('Penguji 1 · Ketua Penguji')
            ->assertSee('Selasa, 12 Jan 2027 · Sesi 1 (08.00–10.00 WIB) · GD421')
            ->assertSee('Seminar Proposal · Terjadwal')
            ->assertSee('Data contoh');

        // ?simulasi=terisi -> baris kelompok aktual terjadwal (Buka ruang) + baris contoh TAIF-7
        $this->actingAs($penguji1)
            ->get(route('m2.examination.index', ['simulasi' => 'terisi']))
            ->assertOk()
            ->assertSee('TAIF-4')
            ->assertSee('Buka ruang')
            ->assertSee('TAIF-7')
            ->assertSee('Data contoh');

        // ?simulasi=kosong -> paksa tampilan Empty State meskipun dosen memiliki kelompok penguji nyata
        $this->actingAs($penguji1)
            ->get(route('m2.examination.index', ['simulasi' => 'kosong']))
            ->assertOk()
            ->assertSee('Belum ada kelompok yang Anda uji')
            ->assertDontSee('TAIF-4')
            ->assertDontSee('TAIF-7');
    });
});
