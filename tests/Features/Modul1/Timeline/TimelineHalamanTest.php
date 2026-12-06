<?php

declare(strict_types=1);

// Halaman web Timeline Periode (FR-M01-03): semua peran membaca, Koordinator menambah/mengubah/menghapus lewat Livewire.

use App\Models\AccountType;
use App\Modules\Modul1\Features\Timeline\Livewire\PeriodTimeline;
use App\Modules\Modul1\Features\Timeline\Models\TimelineActivity;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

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

it('Koordinator menambah, mengubah, menghapus kegiatan; minggu tanpa tanggal memakai rentang minggunya', function () {
    $this->actingAs($this->koor);
    Livewire::test(PeriodTimeline::class)->assertSee('Tambah kegiatan')
        ->call('tambah')->set('form.name', 'Bimbingan')->set('form.week_number', '4')->call('simpan')->assertHasNoErrors()
        ->assertSee('Kegiatan ditambahkan');
    $a = TimelineActivity::query()->where('name', 'Bimbingan')->sole();
    expect($a->normal_open_at->setTimezone('Asia/Jakarta')->format('Y-m-d'))->toBe('2026-09-07');

    Livewire::test(PeriodTimeline::class)->call('ubah', $a->id)->set('form.extra_open_at', '2026-09-20T08:00')->call('simpan')
        ->assertHasErrors('form.extra_open_at');
    Livewire::test(PeriodTimeline::class)->call('ubah', $a->id)->set('form.name', 'Bimbingan rutin')->call('simpan')->assertHasNoErrors();
    expect($a->fresh()->name)->toBe('Bimbingan rutin');

    Livewire::test(PeriodTimeline::class)->call('hapus', $a->id);
    expect(TimelineActivity::query()->whereKey($a->id)->exists())->toBeFalse();
});

it('BAAF memilih prodi dan hanya membaca; Koordinator prodi lain tidak dapat mengubah', function () {
    $this->actingAs($this->baaf);
    Livewire::test(PeriodTimeline::class)->set('prodi', $this->if)->assertSee('Pendaftaran peserta TA')->assertDontSee('Tambah kegiatan')
        ->call('tambah')->assertForbidden();

    $this->actingAs($this->koorTe);
    Livewire::test(PeriodTimeline::class)->set('prodi', $this->if)->assertForbidden();
});
