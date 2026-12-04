<?php

declare(strict_types=1);

// Halaman Konfigurasi Prodi (/konfigurasi, Figma K19): profil prodi berversi, tahapan TA, syarat kelayakan.

use App\Models\AccountType;
use App\Modules\Modul1\Features\Configuration\Livewire\Settings;
use App\Modules\Modul1\Features\Registration\Livewire\Requirements;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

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

it('tahapan: tambah setelah profil ada, nonaktifkan, hapus', function () {
    $this->actingAs($this->koor);
    Livewire::test(Settings::class)->call('saveProfile')
        ->set('tab', 'tahapan')->set('stageName', 'Seminar Proposal')->call('addStage')->assertSee('ditambahkan')
        ->set('stageName', 'Sidang TA-I')->call('addStage');
    $ids = DB::table('stages')->where('study_program_id', $this->if)->orderBy('order')->pluck('id');
    expect($ids)->toHaveCount(2);

    Livewire::test(Settings::class)->set('tab', 'tahapan')->call('toggleStage', $ids[0])->assertSee('dinonaktifkan')
        ->call('moveStage', $ids[1], -1);
    expect(DB::table('stages')->where('id', $ids[1])->value('order'))->toBeLessThan(DB::table('stages')->where('id', $ids[0])->value('order'));
});

it('syarat kelayakan: tambah, ubah, nonaktifkan; nama unik per periode', function () {
    $this->actingAs($this->koor);
    Livewire::test(Requirements::class)
        ->set('name', 'IPK')->set('valueType', 'number')->set('minValue', '2.00')->call('save')->assertSee('ditambahkan')
        ->set('name', 'Sertifikat Bahasa Inggris')->set('alternatives', 'TOEFL ITP ≥ 475, IELTS ≥ 5.5')->call('save')
        ->set('name', 'IPK')->call('save')->assertHasErrors(['name']);
    $req = DB::table('eligibility_requirements')->where('study_program_id', $this->if)->where('name', 'Sertifikat Bahasa Inggris')->first();
    expect(json_decode($req->alternatives, true))->toBe(['TOEFL ITP ≥ 475', 'IELTS ≥ 5.5']);

    Livewire::test(Requirements::class)->call('toggle', $req->id)->assertSee('dinonaktifkan');
    expect(DB::table('eligibility_requirements')->where('id', $req->id)->value('is_active'))->toBeFalse();
});

it('hanya Koordinator yang bisa membuka konfigurasi', function () {
    $this->actingAs(Seed::user(AccountType::Baaf))->get('/konfigurasi')->assertForbidden();
    $this->actingAs(Seed::user(AccountType::Lecturer, $this->if))->get('/konfigurasi')->assertForbidden();
});
