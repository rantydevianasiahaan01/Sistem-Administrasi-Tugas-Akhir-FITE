<?php

declare(strict_types=1);

// Halaman "Penetapan & Publikasi Pembimbing" (prototipe HTML v6 #/koor/pembimbing, FR-M03-04, FR-M03-06):
// A. Perlu validasi → Setujui/Tolak; B. Siap dipublikasikan → centang + publikasi massal; C. Sudah dipublikasikan.

use App\Models\AccountType;
use App\Modules\Modul1\Features\Titles\Livewire\SupervisorValidations;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;

beforeEach(function () {
    Seed::bindRealReaders();
    $this->if = Seed::program('IF');
    $this->period = Seed::period($this->if);
    Seed::profile($this->if, $this->period);

    $this->koor = Seed::user(AccountType::Coordinator, $this->if);
    $this->d1 = Seed::user(AccountType::Lecturer, $this->if);
    $this->d2 = Seed::user(AccountType::Lecturer, $this->if);
    $mhs = collect(range(1, 2))->map(function () {
        $s = Seed::user(AccountType::Student, $this->if);
        Seed::registration($s->id, $this->period, [], 'eligible');

        return $s;
    })->all();

    Sanctum::actingAs($this->koor, ['modul1:*']);
    $this->g1 = (int) $this->postJson('/api/v1/groups', ['name' => 'TAIF-1', 'member_ids' => [$mhs[0]->id]])->assertCreated()->json('data.id');
    $this->g2 = (int) $this->postJson('/api/v1/groups', ['name' => 'TAIF-2', 'member_ids' => [$mhs[1]->id]])->assertCreated()->json('data.id');
    $this->postJson("/api/v1/groups/{$this->g1}/publish")->assertOk();
    $this->postJson("/api/v1/groups/{$this->g2}/publish")->assertOk();

    $this->usul = function (int $group, $student, string $title, $lecturer): int {
        Sanctum::actingAs($student, ['modul1:*']);
        $id = (int) $this->postJson("/api/v1/groups/{$group}/title-proposals", [
            'title' => $title, 'description' => 'Deskripsi rencana pengerjaan yang cukup panjang.', 'field' => 'Sistem Cerdas', 'proposal' => proposalPdf(),
        ])->assertCreated()->json('data.id');
        Sanctum::actingAs($lecturer, ['modul1:*']);
        $this->postJson("/api/v1/title-proposals/{$id}/claim")->assertOk();

        return $id;
    };
    $this->p1 = ($this->usul)($this->g1, $mhs[0], 'Deteksi Hama Daun Kopi', $this->d1);
    $this->p2 = ($this->usul)($this->g2, $mhs[1], 'Analisis Sentimen Wisata Danau Toba', $this->d2);
});

it('menampilkan tab berangka (tanpa kotak 5 langkah) dan tab Perlu validasi dengan dosen pengambil serta bebannya', function () {
    $this->actingAs($this->koor)->get('/penetapan-pembimbing')->assertOk()
        ->assertSee('Penetapan &amp; Publikasi Pembimbing', false)
        ->assertDontSee('Validasi pembimbing')->assertDontSee('Dosen memilih usulan') // kotak alur 5 langkah dihapus (9 Des 2026)
        ->assertSee('Perlu validasi')->assertSee('Deteksi Hama Daun Kopi')->assertSee($this->d1->name)
        ->assertSee('beban 0')
        ->assertSee('Siap dipublikasikan')->assertSee('Sudah dipublikasikan')->assertSee('Menunggu dosen');

    $this->actingAs($this->koor);
    Livewire::test(SupervisorValidations::class)->assertSet('tab', 'validasi')
        ->set('tab', 'publikasi')->assertSee('Kelompok muncul di sini setelah pembimbingnya disetujui pada langkah A.')
        ->set('tab', 'menunggu')->assertSee('Tidak ada usulan yang menunggu dosen.');
});

it('setujui memindahkan kelompok ke B; tolak wajib catatan dan mengembalikan usulan ke dosen lain', function () {
    $this->actingAs($this->koor);
    Livewire::test(SupervisorValidations::class)
        ->set("secondary.{$this->p1}", (string) $this->d2->id)
        ->call('approve', $this->p1)
        ->assertSet('problems', [])
        ->assertSee('TAIF-1: '.$this->d1->name.' ditetapkan sebagai Pembimbing 1.')
        ->set('tab', 'publikasi')
        ->assertSeeInOrder(['Siap dipublikasikan', 'TAIF-1', 'Deteksi Hama Daun Kopi', $this->d1->name, $this->d2->name])
        ->assertDontSee('Belum ada Pembimbing 1')
        ->set('tab', 'validasi')
        ->call('reject', $this->p2)->assertHasErrors('note')
        ->set('note', 'Bidang dosen tidak sesuai topik.')
        ->call('reject', $this->p2)->assertHasNoErrors()
        ->assertSee('ditolak; usulan kembali terbuka');

    expect(DB::table('title_proposals')->where('id', $this->p1)->value('status'))->toBe('approved')
        ->and(DB::table('title_proposals')->where('id', $this->p2)->value('status'))->toBe('pending_lecturer')
        ->and(DB::table('group_lecturers')->where('ta_group_id', $this->g1)->where('is_active', true)->pluck('role')->sort()->values()->all())
        ->toBe(['supervisor_1', 'supervisor_2']);
});

it('publikasi massal di bagian B mengaktifkan bimbingan dan memindahkan kelompok ke C', function () {
    $this->actingAs($this->koor);
    $c = Livewire::test(SupervisorValidations::class)
        ->call('approve', $this->p1)->call('approve', $this->p2)
        ->call('publishSelected')->assertSet('problems', ['Centang minimal satu kelompok yang akan dipublikasikan.'])
        ->set('selected', [(string) $this->g1, (string) $this->g2])
        ->call('publishSelected')
        ->assertSet('problems', [])->assertSet('selected', []);
    $c->assertSee('Pembimbing dipublikasikan: TAIF-1, TAIF-2.');

    expect(DB::table('ta_groups')->whereIn('id', [$this->g1, $this->g2])->where('is_published', true)->where('room_stage', 'c')->count())->toBe(2)
        ->and(DB::table('notifications')->where('notifiable_id', $this->d1->id)->where('data', 'like', '%supervisors_published%')->exists())->toBeTrue();
    $c->set('tab', 'publikasi')->assertSee('Tidak ada yang menunggu publikasi.')
        ->set('tab', 'terbit')->assertSee('TAIF-1')->assertSee('Buka ruang');
});

it('hanya Koordinator prodi yang boleh membuka dan memublikasikan', function () {
    $this->actingAs($this->d1)->get('/penetapan-pembimbing')->assertForbidden();
    $this->actingAs($this->d1);
    Livewire::test(SupervisorValidations::class)->assertForbidden();
});
