<?php

declare(strict_types=1);

// Data SK Pembimbing (FR-M03-07): baris per mahasiswa dari kelompok berpembimbing terpublikasi dan berjudul,
// ekspor .xlsx dengan X-Skipped-Groups, terbit sebagai pengumuman berlampiran.

use App\Models\AccountType;
use App\Modules\Modul1\Contracts\Configuration\ConfigurationSnapshotBuilder;
use App\Modules\Modul1\Features\Grouping\Livewire\SupervisorSk;
use App\Modules\Modul1\Features\Grouping\Services\SupervisorSkService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function () {
    Seed::bindRealReaders();
    Storage::fake('local');
    $this->if = Seed::program('IF');
    $this->period = Seed::period($this->if);
    $this->koor = Seed::user(AccountType::Coordinator, $this->if);
    $this->baaf = Seed::user(AccountType::Baaf);
    $this->mhs = Seed::user(AccountType::Student, $this->if);
    $this->p1 = Seed::user(AccountType::Lecturer, $this->if);
    Seed::profile($this->if, $this->period);
    $snap = app(ConfigurationSnapshotBuilder::class)->current($this->if, $this->period)->snapshot;

    $this->siap = Seed::group($this->if, $this->period, $this->koor->id, $snap, 'TAIF-1');
    $this->belum = Seed::group($this->if, $this->period, $this->koor->id, $snap, 'TAIF-2');
    DB::table('group_members')->insert(['ta_group_id' => $this->siap, 'student_id' => $this->mhs->id, 'is_active' => true, 'joined_at' => now(),
        'ta_registration_id' => Seed::registration($this->mhs->id, $this->period, [], 'eligible')]);
    DB::table('group_lecturers')->insert(['ta_group_id' => $this->siap, 'lecturer_id' => $this->p1->id, 'role' => 'supervisor_1',
        'assigned_by' => $this->koor->id, 'assigned_at' => now(), 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    DB::table('ta_groups')->where('id', $this->siap)->update(['is_published' => true, 'published_at' => now(), 'room_stage' => 'c', 'current_title' => 'Sistem Monitoring Air']);
});

it('hanya kelompok berpembimbing terpublikasi dan berjudul yang masuk; sisanya dihitung dilewati (AC1)', function () {
    $d = app(SupervisorSkService::class)->rows($this->if, $this->period);

    expect($d['rows'])->toHaveCount(1)->and($d['skipped'])->toBe(1)
        ->and($d['rows'][0])->toMatchArray(['nim' => $this->mhs->username, 'code' => 'TAIF-1', 'title' => 'Sistem Monitoring Air', 'p1' => $this->p1->name]);
});

it('ekspor .xlsx untuk Koordinator & BAAF dengan header X-Skipped-Groups; mahasiswa 403', function () {
    $this->actingAs($this->koor)->get(route('m1.exports.supervisor-sk', ['period_id' => $this->period]))
        ->assertOk()->assertHeader('X-Skipped-Groups', '1')->assertDownload('data-sk-pembimbing.xlsx');
    $this->actingAs($this->baaf)->get(route('m1.exports.supervisor-sk', ['study_program_id' => $this->if]))->assertOk();
    $this->actingAs($this->mhs)->get(route('m1.exports.supervisor-sk'))->assertForbidden();
    $this->actingAs($this->mhs)->get(route('m1.dokumen-resmi.index'))->assertForbidden();
    $this->actingAs($this->koor)->get(route('m1.dokumen-resmi.index'))->assertOk()->assertSee('Sistem Monitoring Air');
});

it('SK PDF diterbitkan sebagai pengumuman tersemat berlampiran untuk prodi (AC2)', function () {
    $this->actingAs($this->koor);
    Livewire::test(SupervisorSk::class)->call('terbitkan')->assertHasErrors('berkas');
    Livewire::test(SupervisorSk::class)
        ->set('berkas', UploadedFile::fake()->createWithContent('SK.pdf', "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n"))
        ->call('terbitkan')->assertHasNoErrors()->assertSee('SK Pembimbing diterbitkan');

    $a = DB::table('announcements')->where('title', 'like', 'SK Pembimbing Tugas Akhir%')->sole();
    expect((bool) $a->is_pinned)->toBeTrue()->and($a->published_at)->not->toBeNull()
        ->and(DB::table('announcement_study_program')->where('announcement_id', $a->id)->value('study_program_id'))->toBe($this->if)
        ->and(DB::table('announcement_attachments')->where('announcement_id', $a->id)->where('is_active', true)->exists())->toBeTrue();
});
