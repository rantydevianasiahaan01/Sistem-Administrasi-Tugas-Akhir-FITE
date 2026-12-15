<?php

declare(strict_types=1);

// Tahapan TA › jadwal pengumpulan tahap utama dan jendela Tambahan. Menggantikan halaman Timeline
// yang dilepas (15 Des 2026): Koordinator mengatur jendela Normal + Tambahan dari Konfigurasi Prodi.

use App\Models\AccountType;
use App\Modules\Modul1\Features\Configuration\Livewire\Settings;
use App\Modules\Modul1\Features\Documents\Services\DocumentSubmissionService;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;

beforeEach(function () {
    Seed::bindRealReaders();
    $this->if = Seed::program('IF');
    $this->period = Seed::period($this->if);
    $this->koor = Seed::user(AccountType::Coordinator, $this->if);
    $this->actingAs($this->koor);
    $this->lw = Livewire::test(Settings::class)->call('saveProfile')->set('tab', 'tahapan')->call('buatTahapUtama');
    $this->stage = fn (string $n) => (int) DB::table('stages')->where('study_program_id', $this->if)->where('name', $n)->value('id');
});

/** Kegiatan timeline utama tahap (baris yang dipakai halaman Dokumen untuk buka-tutup unggahan). */
function kegiatanTahap(int $stageId): ?object
{
    return DB::table('timeline_activities')->where('stage_id', $stageId)->where('activity_type', 'ta_activity')->first();
}

it('Koordinator mengatur jadwal pengumpulan tahap utama beserta jendela Tambahan; halaman Dokumen memakai jadwal itu', function () {
    $this->lw->assertSee('Jadwal pengumpulan dokumen · Seminar Proposal')
        ->assertSet('jadwalUtama', ['buka' => '', 'tutup' => '', 'tambahan_buka' => '', 'tambahan_tutup' => ''])
        ->set('jadwalUtama.buka', '2026-11-24')->set('jadwalUtama.tutup', '2026-12-01')
        ->set('jadwalUtama.tambahan_buka', '2026-12-07')->set('jadwalUtama.tambahan_tutup', '2026-12-14')
        ->call('simpanJadwalUtama')->assertHasNoErrors()
        ->assertSee('Jadwal pengumpulan Seminar Proposal disimpan.');

    $a = kegiatanTahap(($this->stage)('Seminar Proposal'));
    expect($a)->not->toBeNull()
        // 00.00 dan 23.59.59 WIB disimpan dalam UTC (WIB = UTC+7).
        ->and(substr((string) $a->normal_open_at, 0, 19))->toBe('2026-11-23 17:00:00')
        ->and(substr((string) $a->extra_open_at, 0, 19))->toBe('2026-12-06 17:00:00')
        ->and(substr((string) $a->extra_close_at, 0, 19))->toBe('2026-12-14 16:59:59');

    // Dibuka lagi: isian terisi dari basis data.
    Livewire::test(Settings::class)->set('tab', 'tahapan')
        ->assertSet('jadwalUtama', ['buka' => '2026-11-24', 'tutup' => '2026-12-01', 'tambahan_buka' => '2026-12-07', 'tambahan_tutup' => '2026-12-14']);

    // Halaman Dokumen kelompok membaca jendela yang sama.
    $group = Seed::group($this->if, $this->period, $this->koor->id, ['version' => 1], 'TAIF-1');
    $w = app(DocumentSubmissionService::class)->window($group, ($this->stage)('Seminar Proposal'));
    expect($w['extra_open_at'])->toStartWith('2026-12-06T17:00:00')
        ->and($w['extra_close_at'])->toStartWith('2026-12-14T16:59:59');
});

it('validasi jendela Tambahan: harus berpasangan, setelah jendela utama ditutup, dan tutup tidak sebelum buka', function () {
    $lw = $this->lw->set('jadwalUtama.buka', '2026-11-24')->set('jadwalUtama.tutup', '2026-12-01');

    $lw->set('jadwalUtama.tambahan_buka', '2026-12-07')->call('simpanJadwalUtama')
        ->assertHasErrors(['jadwalUtama.tambahan_buka'])->assertSee('Jendela Tambahan harus punya tanggal buka dan tutup.');
    $lw->set('jadwalUtama.tambahan_buka', '2026-11-28')->set('jadwalUtama.tambahan_tutup', '2026-12-05')->call('simpanJadwalUtama')
        ->assertHasErrors(['jadwalUtama.tambahan_buka'])->assertSee('Jendela Tambahan dimulai setelah jendela Normal ditutup.');
    $lw->set('jadwalUtama.tambahan_buka', '2026-12-10')->set('jadwalUtama.tambahan_tutup', '2026-12-07')->call('simpanJadwalUtama')
        ->assertHasErrors(['jadwalUtama.tambahan_tutup'])->assertSee('Tanggal tutup Tambahan tidak boleh sebelum tanggal buka.');
    $lw->set('jadwalUtama.tutup', '2026-11-20')->set('jadwalUtama.tambahan_buka', '')->set('jadwalUtama.tambahan_tutup', '')
        ->call('simpanJadwalUtama')->assertHasErrors(['jadwalUtama.tutup']);
    $lw->set('jadwalUtama.tutup', 'bukan-tanggal')->call('simpanJadwalUtama')->assertHasErrors(['jadwalUtama.tutup']);

    expect(kegiatanTahap(($this->stage)('Seminar Proposal')))->toBeNull(); // tidak ada yang tersimpan

    // Tambahan tanpa jadwal utama ditolak.
    $lw->set('jadwalUtama', ['buka' => '', 'tutup' => '', 'tambahan_buka' => '2026-12-07', 'tambahan_tutup' => '2026-12-14'])
        ->call('simpanJadwalUtama')->assertHasErrors(['jadwalUtama.tambahan_buka'])
        ->assertSee('Isi tanggal buka jadwal utama sebelum jendela Tambahan.');
});

it('mengosongkan Tambahan menutup jendela tambahan; mengosongkan semua menghapus jadwal tahap', function () {
    $lw = $this->lw->set('jadwalUtama', ['buka' => '2026-11-24', 'tutup' => '2026-12-01', 'tambahan_buka' => '2026-12-07', 'tambahan_tutup' => '2026-12-14'])
        ->call('simpanJadwalUtama')->assertHasNoErrors();

    $lw->set('jadwalUtama.tambahan_buka', '')->set('jadwalUtama.tambahan_tutup', '')->call('simpanJadwalUtama')->assertHasNoErrors();
    $a = kegiatanTahap(($this->stage)('Seminar Proposal'));
    expect($a->extra_open_at)->toBeNull()->and($a->extra_close_at)->toBeNull()->and($a->normal_open_at)->not->toBeNull();

    $lw->set('jadwalUtama', ['buka' => '', 'tutup' => '', 'tambahan_buka' => '', 'tambahan_tutup' => ''])
        ->call('simpanJadwalUtama')->assertHasNoErrors()->assertSee('Jadwal pengumpulan Seminar Proposal dikosongkan.');
    expect(kegiatanTahap(($this->stage)('Seminar Proposal')))->toBeNull();
});

it('pindah tab tahap utama memuat jadwal tahap itu sendiri', function () {
    $this->lw->set('jadwalUtama', ['buka' => '2026-11-24', 'tutup' => '2026-12-01', 'tambahan_buka' => '', 'tambahan_tutup' => ''])
        ->call('simpanJadwalUtama')->assertHasNoErrors()
        ->set('tahapId', ($this->stage)('Sidang TA-I'))
        ->assertSee('Jadwal pengumpulan dokumen · Sidang TA-I')
        ->assertSet('jadwalUtama.buka', '')
        ->set('tahapId', ($this->stage)('Seminar Proposal'))
        ->assertSet('jadwalUtama.buka', '2026-11-24');
});

it('kartu sub-tahap juga punya jendela Tambahan: tersimpan, tampil di kartu, dan terisi saat diubah', function () {
    $this->lw->call('tambahTahap')
        ->set('form.name', 'Pengajuan Judul')->set('form.buka', '2026-09-08')->set('form.tutup', '2026-09-14')
        ->set('form.tambahan_buka', '2026-09-10')->set('form.tambahan_tutup', '2026-09-20')
        ->call('simpanTahap')->assertHasErrors(['form.tambahan_buka'])
        ->set('form.tambahan_buka', '2026-09-15')->set('form.tambahan_tutup', '2026-09-12')
        ->call('simpanTahap')->assertHasErrors(['form.tambahan_tutup'])
        ->set('form.tambahan_tutup', '2026-09-20')
        ->call('simpanTahap')->assertHasNoErrors()
        ->assertSee('8 Sep 2026 – 14 Sep 2026')->assertSee('Tambahan 15 Sep 2026 – 20 Sep 2026')
        ->call('ubahTahap', ($this->stage)('Pengajuan Judul'))
        ->assertSet('form.tambahan_buka', '2026-09-15')->assertSet('form.tambahan_tutup', '2026-09-20');

    expect(kegiatanTahap(($this->stage)('Pengajuan Judul'))->extra_open_at)->not->toBeNull();
});
