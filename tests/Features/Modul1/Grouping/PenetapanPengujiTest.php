<?php

declare(strict_types=1);

// Penetapan Penguji Koordinator (revisi 9 Des 2026; prototipe HTML v6 #/koor/penguji):
// Belum ditetapkan → Draf (belum memberi peran/notifikasi) → Dipublikasikan (peran aktif + notifikasi) → Batalkan.

use App\Models\AccountType;
use App\Modules\Modul1\Features\Grouping\Livewire\ExaminerAssignments;
use App\Modules\Modul1\Features\Titles\Livewire\SupervisorValidations;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;

uses(DatabaseTransactions::class);

beforeEach(function () {
    Seed::bindRealReaders();
    $this->if = Seed::program('IF');
    $this->period = Seed::period($this->if);
    Seed::profile($this->if, $this->period);
    $this->koor = Seed::user(AccountType::Coordinator, $this->if);
    $this->d1 = Seed::user(AccountType::Lecturer, $this->if);
    $this->e1 = Seed::user(AccountType::Lecturer, $this->if);
    $this->e2 = Seed::user(AccountType::Lecturer, $this->if);
    $mhs = Seed::user(AccountType::Student, $this->if);
    Seed::registration($mhs->id, $this->period, [], 'eligible');
    $mhs2 = Seed::user(AccountType::Student, $this->if);
    Seed::registration($mhs2->id, $this->period, [], 'eligible');

    Sanctum::actingAs($this->koor, ['modul1:*']);
    $this->g = (int) $this->postJson('/api/v1/groups', ['name' => 'TAIF-1', 'member_ids' => [$mhs->id]])->assertCreated()->json('data.id');
    $this->gBelum = (int) $this->postJson('/api/v1/groups', ['name' => 'TAIF-2', 'member_ids' => [$mhs2->id]])->assertCreated()->json('data.id');
    $this->postJson("/api/v1/groups/{$this->g}/publish")->assertOk();
    $this->postJson("/api/v1/groups/{$this->gBelum}/publish")->assertOk();
    Sanctum::actingAs($mhs, ['modul1:*']);
    $p = (int) $this->postJson("/api/v1/groups/{$this->g}/title-proposals", [
        'title' => 'Deteksi Hama Daun Kopi', 'description' => 'Deskripsi rencana pengerjaan yang cukup panjang.', 'field' => 'Sistem Cerdas', 'proposal' => proposalPdf(),
    ])->assertCreated()->json('data.id');
    Sanctum::actingAs($this->d1, ['modul1:*']);
    $this->postJson("/api/v1/title-proposals/{$p}/claim")->assertOk();
    $this->actingAs($this->koor);
    Livewire::test(SupervisorValidations::class)->call('approve', $p)->set('selected', [(string) $this->g])->call('publishSelected');
});

it('status Belum ditetapkan → Draf → Dipublikasikan; draf belum memberi peran maupun notifikasi', function () {
    $this->actingAs($this->koor)->get('/penetapan-penguji')->assertOk()
        ->assertSee('Penetapan Penguji')->assertSee('Belum ditetapkan')->assertSee('TAIF-1')
        ->assertSee('Belum dapat ditetapkan')->assertSee('TAIF-2')->assertSee('Publikasikan pembimbing kelompok lebih dulu.'); // TAIF-2 belum punya pembimbing terpublikasi

    $c = Livewire::test(ExaminerAssignments::class)
        ->call('edit', $this->g)->assertSet('editingId', $this->g)
        ->set('examiner1', (string) $this->e1->id)->set('examiner2', (string) $this->e2->id)
        ->call('saveDraft')->assertHasNoErrors()->assertSee('Draf penguji disimpan');
    expect(DB::table('examiner_drafts')->where('ta_group_id', $this->g)->exists())->toBeTrue()
        ->and(DB::table('group_lecturers')->where('ta_group_id', $this->g)->whereIn('role', ['examiner_1', 'examiner_2'])->exists())->toBeFalse()
        ->and(DB::table('notifications')->where('notifiable_id', $this->e1->id)->where('data', 'like', '%examiner_assigned%')->exists())->toBeFalse();
    $c->set('filter', 'draf')->assertSee('TAIF-1')->assertSee($this->e1->name)
        ->call('publishDraft', $this->g)->assertSee('Draf penguji dipublikasikan');

    expect(DB::table('examiner_drafts')->where('ta_group_id', $this->g)->exists())->toBeFalse()
        ->and(DB::table('group_lecturers')->where('ta_group_id', $this->g)->where('is_active', true)->whereIn('role', ['examiner_1', 'examiner_2'])->count())->toBe(2)
        ->and(DB::table('notifications')->where('notifiable_id', $this->e1->id)->where('data', 'like', '%examiner_assigned%')->exists())->toBeTrue();
    $c->set('filter', 'terbit')->assertSee('TAIF-1')->assertSee('Dipublikasikan')
        ->call('cancel', $this->g)->assertSee('Penetapan penguji dibatalkan');
    expect(DB::table('group_lecturers')->where('ta_group_id', $this->g)->where('is_active', true)->whereIn('role', ['examiner_1', 'examiner_2'])->exists())->toBeFalse();
});

it('pembimbing tidak boleh jadi penguji; penguji 1 dan 2 harus berbeda; hanya Koordinator', function () {
    $this->actingAs($this->koor);
    Livewire::test(ExaminerAssignments::class)->call('edit', $this->g)
        ->set('examiner1', (string) $this->d1->id)->set('examiner2', (string) $this->e2->id)
        ->call('publish')->assertHasErrors('examiner1')
        ->set('examiner1', (string) $this->e2->id)->call('saveDraft')->assertHasErrors('examiner1');
    expect(DB::table('examiner_drafts')->count())->toBe(0);

    $this->actingAs($this->d1)->get('/penetapan-penguji')->assertForbidden();
});
