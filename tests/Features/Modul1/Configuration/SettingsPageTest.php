<?php

declare(strict_types=1);

// Halaman Konfigurasi Prodi (/konfigurasi, Figma K19): profil prodi berversi, tahapan TA, syarat kelayakan.

use App\Models\AccountType;
use App\Modules\Modul1\Features\Configuration\Livewire\RequiredDocuments;
use App\Modules\Modul1\Features\Configuration\Livewire\Settings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;

beforeEach(function () {
    Seed::bindRealReaders();
    $this->if = Seed::program('IF');
    $this->period = Seed::period($this->if);
    $this->koor = Seed::user(AccountType::Coordinator, $this->if);
});

it('Koordinator menyimpan profil prodi; perubahan nilai menaikkan versi', function () {
    $this->actingAs($this->koor)->get('/konfigurasi')->assertOk()->assertSeeLivewire(Settings::class)->assertDontSee('Prototipe');

    Livewire::test(Settings::class)->set('p.max_group_members', 3)->call('saveProfile')->assertSee('versi 1');
    Livewire::test(Settings::class)->assertSet('p.max_group_members', 3)
        ->set('p.min_guidance.count', 10)->call('saveProfile')->assertSee('versi 2');
    expect(DB::table('program_configurations')->where('study_program_id', $this->if)->value('version'))->toBe(2);

    Livewire::test(Settings::class)->set('p.group_code_format', 'TAIF')->call('saveProfile')->assertHasErrors(['p.group_code_format']);
});

it('tenggat LA mingguan (hari dan jam) diatur di tab Tahapan TA, bukan di Profil prodi', function () {
    $this->actingAs($this->koor);
    Livewire::test(Settings::class)->assertDontSee('Hari tenggat')
        ->set('tab', 'tahapan')->call('simpanLa')->assertSee('Simpan tab Profil prodi dulu.');

    $lw = Livewire::test(Settings::class)->set('p.max_group_members', 3)->call('saveProfile')
        ->set('tab', 'tahapan')->assertSee('LA mingguan')->assertSee('Hari tenggat')->assertSee('Jam tenggat')
        ->set('p.max_group_members', 5) // isian Profil yang belum disimpan tidak ikut tersimpan
        ->set('p.la_deadline.day', 'thu')->set('p.la_deadline.time', '20:00')->call('simpanLa')->assertHasNoErrors()
        ->assertSee('Tenggat LA mingguan disimpan: setiap Kamis pukul 20:00 WIB.');
    $p = json_decode(DB::table('program_configurations')->where('study_program_id', $this->if)->value('parameters'), true);
    expect($p['la_deadline'])->toBe(['day' => 'thu', 'time' => '20:00'])->and($p['max_group_members'])->toBe(3);

    $lw->set('p.la_deadline.time', '25:00')->call('simpanLa')->assertHasErrors(['p.la_deadline.time']);
});

it('tahapan: kartu per tahap utama; tambah tahap berisi nama, syarat dimulai, mode, rantai approval, dan timeline (12 Des 2026)', function () {
    $this->actingAs($this->koor);
    $lw = Livewire::test(Settings::class)->call('saveProfile')->set('tab', 'tahapan')->assertSee('Belum ada tahap utama.')
        ->call('buatTahapUtama')->assertSeeInOrder(['Seminar Proposal', 'Sidang TA-I', 'Seminar Hasil', 'Sidang TA-II', 'Tambah tahap'])
        ->assertDontSee('ubahTahap(', false);
    $id = fn (string $n) => (int) DB::table('stages')->where('study_program_id', $this->if)->where('name', $n)->value('id');

    // Tambah: nama wajib, tanggal tutup tidak boleh sebelum buka.
    $lw->call('tambahTahap')->assertSee('Tahap baru · Seminar Proposal')
        ->call('simpanTahap')->assertHasErrors(['form.name' => 'required'])
        ->set('form.name', 'Pengajuan Judul')->set('form.rantai', 'co')->set('form.buka', '2026-09-08')->set('form.tutup', '2026-09-01')
        ->call('simpanTahap')->assertHasErrors(['form.tutup']);
    expect(DB::table('stages')->where('name', 'Pengajuan Judul')->exists())->toBeFalse();

    $lw->set('form.tutup', '2026-09-14')
        ->set('form.syarat', '<b>Pendaftaran</b> peserta   dan kelompok selesai')
        ->call('simpanTahap')->assertHasNoErrors()
        ->assertSee('Tahap "Pengajuan Judul" ditambahkan ke Seminar Proposal.')->assertSee('8 Sep 2026 – 14 Sep 2026')
        ->assertSeeInOrder(['Pengajuan Judul', 'Syarat dimulai', 'Pendaftaran peserta dan kelompok selesai', 'Approval', 'Timeline'])
        ->call('tambahTahap')->set('form.name', 'Seminar Proposal')->call('simpanTahap')->assertHasErrors(['form.name'])
        ->set('form.name', 'Bimbingan Proposal')->set('form.mode', 'timeline_only')->call('simpanTahap')->assertHasNoErrors()
        ->assertSee('Cukup timeline (tidak perlu approval)')->assertSee('Tidak ada');

    expect(DB::table('stages')->where('id', $id('Pengajuan Judul'))->value('parent_stage_id'))->toBe($id('Seminar Proposal'))
        ->and(DB::table('stage_approval_steps')->where('stage_id', $id('Pengajuan Judul'))->pluck('approver_role')->all())->toBe(['coordinator'])
        ->and(DB::table('stages')->where('id', $id('Bimbingan Proposal'))->value('mode'))->toBe('timeline_only')
        ->and(DB::table('stages')->where('study_program_id', $this->if)->orderBy('order')->pluck('name')->all())
        ->toBe(['Pengajuan Judul', 'Bimbingan Proposal', 'Seminar Proposal', 'Sidang TA-I', 'Seminar Hasil', 'Sidang TA-II']);

    // Jadwal masuk Timeline Kegiatan sebagai kegiatan utama tahap (minggu dihitung dari tanggal buka).
    $a = DB::table('timeline_activities')->where('stage_id', $id('Pengajuan Judul'))->first();
    expect($a->name)->toBe('Pengajuan Judul')->and($a->week_number)->toBe(4)
        ->and(DB::table('timeline_activities')->where('stage_id', $id('Bimbingan Proposal'))->exists())->toBeFalse();

    // Ubah: mode, rantai approval, dan jadwal; tanggal dikosongkan menghapus jadwal.
    $lw->call('ubahTahap', $id('Pengajuan Judul'))->assertSet('form.buka', '2026-09-08')->assertSet('form.rantai', 'co')
        ->assertSet('form.syarat', 'Pendaftaran peserta dan kelompok selesai')
        ->set('form.syarat', '')->set('form.rantai', 'sv')->set('form.tutup', '2026-09-20')->call('simpanTahap')->assertHasNoErrors()
        ->assertSee('Tahap "Pengajuan Judul" disimpan.')->assertSee('8 Sep 2026 – 20 Sep 2026');
    expect(DB::table('stage_approval_steps')->where('stage_id', $id('Pengajuan Judul'))->pluck('approver_role')->all())->toBe(['supervisor'])
        ->and(DB::table('stages')->where('id', $id('Pengajuan Judul'))->value('prerequisite'))->toBeNull()
        ->and(DB::table('timeline_activities')->where('stage_id', $id('Pengajuan Judul'))->count())->toBe(1);
    $lw->call('ubahTahap', $id('Pengajuan Judul'))->set('form.buka', '')->set('form.tutup', '')->call('simpanTahap');
    expect(DB::table('timeline_activities')->where('stage_id', $id('Pengajuan Judul'))->exists())->toBeFalse();

    // Urutan sub-tahap dapat digeser; tahap utama tetap terakhir.
    $lw->call('pindahTahap', $id('Bimbingan Proposal'), -1);
    expect(DB::table('stages')->where('study_program_id', $this->if)->orderBy('order')->limit(3)->pluck('name')->all())
        ->toBe(['Bimbingan Proposal', 'Pengajuan Judul', 'Seminar Proposal']);

    // Tab lain hanya berisi tahap utamanya.
    $lw->set('tahapId', $id('Sidang TA-I'))->assertDontSee('Pengajuan Judul')->assertSee('ke Sidang TA-I');
});

it('tahapan: nonaktifkan dan hapus tahap beserta jadwalnya; empat tahap utama tetap (tidak dapat diubah, dinonaktifkan, atau dihapus)', function () {
    $this->actingAs($this->koor);
    $lw = Livewire::test(Settings::class)->call('saveProfile')->set('tab', 'tahapan')->call('buatTahapUtama')
        ->call('tambahTahap')->set('form.name', 'Pengajuan Judul')->set('form.buka', '2026-09-08')->call('simpanTahap');
    $sub = (int) DB::table('stages')->where('name', 'Pengajuan Judul')->value('id');
    $utama = (int) DB::table('stages')->where('name', 'Seminar Proposal')->value('id');
    expect(DB::table('timeline_activities')->where('stage_id', $sub)->exists())->toBeTrue();

    $lw->call('toggleAktif', $sub)->assertSee('dinonaktifkan');
    expect(DB::table('stages')->where('id', $sub)->value('is_active'))->toBeFalse();

    $lw->assertDontSee("ubahTahap($utama)", false)
        ->call('hapusTahap', $utama)->assertSee('Hapus sub-tahapnya lebih dulu.')
        ->call('toggleAktif', $utama)->call('ubahTahap', $utama)->assertSet('ubahId', null);
    expect(DB::table('stages')->where('id', $utama)->value('is_active'))->toBeTrue();
    $lw->call('hapusTahap', $sub)->assertSee('dihapus');
    expect(DB::table('stages')->where('id', $sub)->exists())->toBeFalse()
        ->and(DB::table('timeline_activities')->where('stage_id', $sub)->exists())->toBeFalse()
        ->and(DB::table('stages')->where('id', $utama)->exists())->toBeTrue();
});

it('empat tab: Profil prodi, Tahapan TA, Syarat, Dokumen Wajib; Syarat dan Dokumen Wajib dikelola di tempat', function () {
    $this->actingAs($this->koor);
    Livewire::test(Settings::class)
        ->assertSeeInOrder(['Profil prodi', 'Tahapan TA', 'Syarat', 'Dokumen Wajib'])->assertDontSee('Template')
        ->set('tab', 'syarat')->assertSeeLivewire('modul1-registration::eligibility-requirements')
        ->set('tab', 'dokumen')->assertSeeLivewire('modul1-configuration::required-documents');
});

it('hanya Koordinator yang bisa membuka konfigurasi', function () {
    $this->actingAs(Seed::user(AccountType::Baaf))->get('/konfigurasi')->assertForbidden();
    $this->actingAs(Seed::user(AccountType::Lecturer, $this->if))->get('/konfigurasi')->assertForbidden();
});

it('Syarat kesiapan maju per tahap utama: minimum MoM dan LA mingguan berbeda untuk setiap tahap (12 Des 2026)', function () {
    $this->actingAs($this->koor);
    Livewire::test(Settings::class)->assertDontSee('Minimum LA mingguan')->assertDontSee('Bimbingan per semester')->assertDontSee('Minimum MoM per semester');

    $lw = Livewire::test(Settings::class)->call('saveProfile')->set('tab', 'tahapan')->call('buatTahapUtama')
        ->assertSee('Syarat kesiapan maju · Seminar Proposal')->assertSet('syarat', ['mom' => null, 'la' => 1])->assertSee('Bawaan: 8');
    $id = fn (string $n) => (int) DB::table('stages')->where('study_program_id', $this->if)->where('name', $n)->value('id');

    $lw->set('syarat.mom', 8)->set('syarat.la', 5)->call('simpanSyarat')->assertHasNoErrors()
        ->assertSee('Syarat kesiapan maju Seminar Proposal disimpan: minimal 8 MoM dan 5 LA mingguan.')
        ->set('tahapId', $id('Sidang TA-I'))->assertSee('Syarat kesiapan maju · Sidang TA-I')
        ->set('syarat.mom', 5)->set('syarat.la', 5)->call('simpanSyarat')
        ->set('syarat.la', 31)->call('simpanSyarat')->assertHasErrors(['syarat.la'])
        ->set('syarat.la', 0)->call('simpanSyarat')->assertHasErrors(['syarat.la']); // LA mingguan minimal 1

    expect(DB::table('stages')->where('id', $id('Seminar Proposal'))->first(['min_mom', 'min_la']))->toEqual((object) ['min_mom' => 8, 'min_la' => 5])
        ->and(DB::table('stages')->where('id', $id('Sidang TA-I'))->first(['min_mom', 'min_la']))->toEqual((object) ['min_mom' => 5, 'min_la' => 5])
        ->and(DB::table('stages')->where('id', $id('Seminar Hasil'))->value('min_la'))->toBeNull();
    $lw->set('tahapId', $id('Seminar Proposal'))->assertSet('syarat', ['mom' => 8, 'la' => 5]);
});

it('Dokumen Wajib hanya menampilkan empat tahap utama; sub-tahap tidak menjadi tab (12 Des 2026)', function () {
    $this->actingAs($this->koor);
    Livewire::test(Settings::class)->call('saveProfile')->set('tab', 'tahapan')->call('buatTahapUtama')
        ->call('tambahTahap')->set('form.name', 'Pendaftaran TA')->call('simpanTahap')->assertHasNoErrors();

    Livewire::test(RequiredDocuments::class, ['studyProgram' => $this->if, 'period' => $this->period, 'tanpaJudul' => true])
        ->assertSeeInOrder(['Seminar Proposal', 'Sidang TA-I', 'Seminar Hasil', 'Sidang TA-II'])->assertDontSee('Pendaftaran TA');
});

function templateLaDocx(string $name = 'Template LA Prodi.docx'): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'docx');
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::OVERWRITE);
    $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');
    $zip->addFromString('word/document.xml', '<w:document><w:body><w:p><w:r><w:t>LA</w:t></w:r></w:p></w:body></w:document>');
    $zip->close();

    return UploadedFile::fake()->createWithContent($name, (string) file_get_contents($path));
}

it('Koordinator mengunggah template LA di kotak LA mingguan; versi baru menggantikan versi aktif (12 Des 2026)', function () {
    Storage::fake('local');
    $this->actingAs($this->koor);
    $lw = Livewire::test(Settings::class)->call('saveProfile')->set('tab', 'tahapan')
        ->assertSee('Template LA')->assertSee('Memakai template bawaan sistem.')
        ->call('unggahTemplateLa')->assertHasErrors('templateLa');

    $lw->set('templateLa', UploadedFile::fake()->create('la.pdf', 10, 'application/pdf'))->call('unggahTemplateLa')->assertHasErrors('templateLa');
    $lw->set('templateLa', templateLaDocx())->call('unggahTemplateLa')->assertHasNoErrors()
        ->assertSee('Template LA mingguan diperbarui.')->assertSee('Template LA Prodi.docx');
    $lw->set('templateLa', templateLaDocx('Template LA v2.docx'))->call('unggahTemplateLa')->assertHasNoErrors();

    expect(DB::table('form_templates')->where('study_program_id', $this->if)->where('type', 'la')->count())->toBe(2)
        ->and(DB::table('form_templates')->where('study_program_id', $this->if)->where('type', 'la')->where('is_active', true)->count())->toBe(1);
});

it('DEF-M01-003: sub-tahap yang sudah dipakai dokumen wajib tidak dapat dihapus', function () {
    $this->actingAs($this->koor);
    $lw = Livewire::test(Settings::class)->call('saveProfile')->set('tab', 'tahapan')->call('buatTahapUtama')
        ->call('tambahTahap')->set('form.name', 'Pengajuan Judul')->call('simpanTahap');
    $sub = (int) DB::table('stages')->where('name', 'Pengajuan Judul')->value('id');
    DB::table('required_documents')->insert(['stage_id' => $sub, 'name' => 'Proposal', 'allowed_formats' => 'pdf',
        'scope' => 'per_group', 'created_at' => now(), 'updated_at' => now()]);

    $lw->call('hapusTahap', $sub)->assertSee('Tahap sudah dirujuk kelompok atau data lain. Nonaktifkan tahap ini sebagai gantinya.');
    expect(DB::table('stages')->where('id', $sub)->exists())->toBeTrue()
        ->and(DB::table('required_documents')->where('stage_id', $sub)->exists())->toBeTrue();
});

it('DEF-M01-004: minimum MoM boleh dikosongkan (memakai minimum bawaan profil prodi)', function () {
    $this->actingAs($this->koor);
    $lw = Livewire::test(Settings::class)->set('p.min_guidance.count', 8)->call('saveProfile')->set('tab', 'tahapan')->call('buatTahapUtama')
        ->set('syarat.mom', 5)->set('syarat.la', 2)->call('simpanSyarat')->assertHasNoErrors();
    expect(DB::table('stages')->where('name', 'Seminar Proposal')->value('min_mom'))->toBe(5);

    $lw->set('syarat.mom', '')->call('simpanSyarat')->assertHasNoErrors()->assertSee('MoM sesuai profil prodi (8)');
    expect(DB::table('stages')->where('name', 'Seminar Proposal')->value('min_mom'))->toBeNull();
});

it('DEF-M01-002: pesan rantai approval kosong', function () {
    $this->actingAs($this->koor);
    Livewire::test(Settings::class)->call('saveProfile')->set('tab', 'tahapan')->call('buatTahapUtama')
        ->call('tambahTahap')->set('form.name', 'Pengajuan Judul')->set('form.rantai', '')->call('simpanTahap')
        ->assertHasErrors(['form.rantai'])->assertSee('Rantai approval wajib diisi minimal satu langkah.');
});
