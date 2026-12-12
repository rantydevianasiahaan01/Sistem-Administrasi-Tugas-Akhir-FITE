<?php

declare(strict_types=1);

// Halaman web Timeline Periode (FR-M01-03): semua peran membaca, Koordinator menambah/mengubah/menghapus lewat Livewire.

use App\Models\AccountType;
use App\Modules\Modul1\Features\Timeline\Livewire\PeriodTimeline;
use App\Modules\Modul1\Features\Timeline\Models\TimelineActivity;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;

beforeEach(function () {
    Seed::bindRealReaders();
    $this->if = Seed::program('IF');
    $this->te = Seed::program('TE');
    $this->period = Seed::period($this->if);
    Seed::period($this->te);
    $this->koor = Seed::user(AccountType::Coordinator, $this->if);
    $this->koorTe = Seed::user(AccountType::Coordinator, $this->te);
    $this->mhs = Seed::user(AccountType::Student, $this->if);
    $this->baaf = Seed::user(AccountType::Baaf);
    TimelineActivity::query()->create(['academic_period_id' => $this->period, 'name' => 'Pendaftaran peserta TA', 'activity_type' => 'ta_activity', 'week_number' => 1]);
});

it('mahasiswa membaca timeline prodinya tanpa tombol ubah', function () {
    $this->actingAs($this->mhs)->get(route('m1.timeline.index'))->assertOk()
        ->assertSee('Pendaftaran peserta TA')->assertSee('Hanya-baca')->assertDontSee('Tambah kegiatan');
});

it('Koordinator menyunting langsung di tabel: Tambah kegiatan, Simpan timeline, hapus; minggu dihitung dari tanggal buka (12 Des 2026)', function () {
    $this->actingAs($this->koor);
    $lw = Livewire::test(PeriodTimeline::class)->assertSee('Tambah kegiatan')->assertSee('Simpan timeline')
        ->assertDontSee('Minggu ke-')->assertDontSee('Tanggal minggu')
        ->call('tambahBaris')->assertSee('Belum disimpan')
        ->call('simpanTimeline')->assertHasErrors(['baris.1.name' => 'required', 'baris.1.normal_open' => 'required'])
        ->set('baris.1.name', 'Bimbingan')->set('baris.1.normal_open', '2026-09-08')->set('baris.1.normal_close', '2026-09-30')
        ->call('simpanTimeline')->assertHasNoErrors()->assertSee('Timeline disimpan: 2 kegiatan.')->assertDontSee('Belum disimpan');
    $a = TimelineActivity::query()->where('name', 'Bimbingan')->sole();
    expect($a->week_number)->toBe(4)
        ->and($a->normal_open_at->setTimezone('Asia/Jakarta')->format('Y-m-d H:i'))->toBe('2026-09-08 00:00')
        ->and($a->normal_close_at->setTimezone('Asia/Jakarta')->format('Y-m-d H:i'))->toBe('2026-09-30 23:59');

    $i = collect($lw->get('baris'))->search(fn ($r) => $r['id'] === $a->id);
    $lw->set("baris.$i.extra_open", '2026-09-20')->set("baris.$i.extra_close", '2026-10-05')->call('simpanTimeline')
        ->assertHasErrors("baris.$i.extra_open");
    $lw->set("baris.$i.extra_open", '')->set("baris.$i.extra_close", '')->set("baris.$i.name", 'Bimbingan rutin')->call('simpanTimeline')->assertHasNoErrors();
    expect($a->fresh()->name)->toBe('Bimbingan rutin')
        ->and($a->fresh()->normal_open_at->setTimezone('Asia/Jakarta')->format('Y-m-d H:i'))->toBe('2026-09-08 00:00');

    $lw->call('hapusBaris', $i)->assertSee('Kegiatan dihapus.');
    expect(TimelineActivity::query()->whereKey($a->id)->exists())->toBeFalse();
});
it('BAAF memilih prodi dan hanya membaca; Koordinator prodi lain tidak dapat mengubah', function () {
    $this->actingAs($this->baaf);
    Livewire::test(PeriodTimeline::class)->set('prodi', $this->if)->assertSee('Pendaftaran peserta TA')->assertDontSee('Tambah kegiatan')
        ->call('tambahBaris')->assertForbidden();

    $this->actingAs($this->koorTe);
    Livewire::test(PeriodTimeline::class)->set('prodi', $this->if)->assertForbidden();
});
