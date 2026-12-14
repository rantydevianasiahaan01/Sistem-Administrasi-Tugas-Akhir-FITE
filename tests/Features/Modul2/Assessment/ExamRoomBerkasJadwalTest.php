<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Modul2\Features\Assessment\Livewire\ExamRoomPage;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Features\Modul2\Support\RuangUjian;
use Tests\TestCase;

// AC-F08.1-03 pada PostgreSQL asli: berkas sidang hanya dapat dibuka setelah jadwal berstatus published.
uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function (): void {
    $this->withoutVite();
});

it('mengunci pratinjau berkas selama jadwal belum diterbitkan lalu membukanya setelah terbit', function (): void {
    $r = RuangUjian::buat();
    $pembimbing = User::query()->findOrFail($r['lecturers']['supervisor_2']);

    DB::table('assessment_schedules')->where('id', $r['scheduleId'])->update([
        'status' => 'venue_set', 'published_by' => null, 'published_at' => null,
    ]);

    Livewire::actingAs($pembimbing)
        ->test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->set('tab', 'berkas')
        ->assertSee('Berkas sidang belum dapat dibuka')
        ->assertDontSee('dipratinjau')
        ->call('bukaPratinjauBerkasSidang', 'proposal_ta')
        ->assertSet('pratinjauBerkasSidangKey', null);

    DB::table('assessment_schedules')->where('id', $r['scheduleId'])->update([
        'status' => 'published', 'published_by' => $r['lecturers']['supervisor_1'], 'published_at' => now(),
    ]);

    Livewire::actingAs($pembimbing)
        ->test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->set('tab', 'berkas')
        ->assertDontSee('Berkas sidang belum dapat dibuka')
        ->assertSee('dipratinjau');
});

it('membaca daftar berkas sidang dari checklist dokumen Modul 1 (AC-F08.1-01), berkas yang belum diunggah tidak dapat dipratinjau', function (): void {
    $r = RuangUjian::buat();
    $pembimbing = User::query()->findOrFail($r['lecturers']['supervisor_2']);

    DB::table('required_documents')->insert([
        'stage_id' => $r['stageId'], 'name' => 'Proposal TA', 'allowed_formats' => 'pdf', 'max_size_mb' => 10, 'scope' => 'per_group',
        'is_required' => true, 'turnitin_limit' => 25, 'genai_limit' => 20, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
    ]);

    Livewire::actingAs($pembimbing)
        ->test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->set('tab', 'berkas')
        ->assertSee('Proposal TA')
        ->assertSee('Belum diunggah')
        ->assertSee('0/0 dipratinjau')
        ->assertDontSee('LA MoM Sempro')
        ->call('bukaPratinjauBerkasSidang', 'doc-1')
        ->assertSet('pratinjauBerkasSidangKey', null);
});
