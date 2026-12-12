<?php

declare(strict_types=1);

// Titles — FR-M03-03 (usulan judul satu aktif, klaim dosen FOR UPDATE, tolak dengan alasan,
// dosen hanya melihat judul/deskripsi) dan FR-M03-04 (validasi Koordinator → Pembimbing 1
// lewat SupervisorAssignmentService, tolak pilihan dosen, penetapan langsung, publikasi).
// Acuan: Route API v3 §7.2–7.3.

use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Models\AccountType;
use App\Modules\Modul1\Features\Grouping\Livewire\Groups;
use App\Modules\Modul1\Features\Titles\Livewire\GroupTitle;
use App\Modules\Modul1\Features\Titles\Livewire\LecturerProposals;
use App\Modules\Modul1\Features\Titles\Livewire\SupervisorValidations;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;

beforeEach(function () {
    Seed::bindRealReaders();
    $this->if = Seed::program('IF');
    $this->te = Seed::program('TE');
    $this->period = Seed::period($this->if);
    Seed::profile($this->if, $this->period);

    $this->koor = Seed::user(AccountType::Coordinator, $this->if);
    $this->koorTe = Seed::user(AccountType::Coordinator, $this->te);
    $this->d1 = Seed::user(AccountType::Lecturer, $this->if);
    $this->d2 = Seed::user(AccountType::Lecturer, $this->if);
    $this->dTe = Seed::user(AccountType::Lecturer, $this->te);

    $this->mhs = collect(range(1, 4))->map(function () {
        $s = Seed::user(AccountType::Student, $this->if);
        Seed::registration($s->id, $this->period, [], 'eligible');

        return $s;
    })->all();

    Sanctum::actingAs($this->koor, ['modul1:*']);
    $this->group = (int) $this->postJson('/api/v1/groups', ['name' => 'TAIF-1', 'member_ids' => [$this->mhs[0]->id, $this->mhs[1]->id]])
        ->assertCreated()->json('data.id');
    $this->group2 = (int) $this->postJson('/api/v1/groups', ['name' => 'TAIF-2', 'member_ids' => [$this->mhs[2]->id]])
        ->assertCreated()->json('data.id');
    $this->postJson("/api/v1/groups/{$this->group}/publish")->assertOk();
    $this->postJson("/api/v1/groups/{$this->group2}/publish")->assertOk();
});

function proposalBody(array $override = []): array
{
    return $override + [
        'title' => 'Sistem Deteksi Penyakit Daun Kopi',
        'description' => 'Klasifikasi citra daun kopi memakai CNN untuk petani di Sumatera Utara.',
        'field' => 'Kecerdasan Buatan',
        'proposal' => proposalPdf(),
    ];
}

/** Anggota kelompok mengajukan usulan (kelompok 1: mhs[0], kelompok 2: mhs[2]); mengembalikan id usulan. */
function submitProposal($test, ?int $groupId = null, array $override = []): int
{
    Sanctum::actingAs($groupId === $test->group2 ? $test->mhs[2] : $test->mhs[0], ['modul1:*']);

    return (int) $test->postJson('/api/v1/groups/'.($groupId ?? $test->group).'/title-proposals', proposalBody($override))
        ->assertCreated()->json('data.id');
}

function claimAs($test, $lecturer, int $proposalId)
{
    Sanctum::actingAs($lecturer, ['modul1:*']);

    return $test->postJson("/api/v1/title-proposals/$proposalId/claim");
}

describe('usulan judul (M03-03)', function () {
    it('anggota mengajukan usulan (201, pending_lecturer); usulan aktif kedua → 409', function () {
        Sanctum::actingAs($this->mhs[1], ['modul1:*']);
        $this->postJson("/api/v1/groups/{$this->group}/title-proposals", proposalBody())
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending_lecturer')
            ->assertJsonPath('data.group_id', $this->group)
            ->assertJsonPath('data.submitted_by.id', $this->mhs[1]->id);

        $this->postJson("/api/v1/groups/{$this->group}/title-proposals", proposalBody(['title' => 'Judul Lain Yang Cukup Panjang']))
            ->assertConflict()->assertJsonPath('reasons.0.code', 'active_proposal_exists');
    });

    it('validasi isi 422; bukan anggota, Koordinator, dosen → 403; kelompok tidak ada → 404', function () {
        Sanctum::actingAs($this->mhs[0], ['modul1:*']);
        $this->postJson("/api/v1/groups/{$this->group}/title-proposals", ['title' => 'Pendek'])
            ->assertUnprocessable()->assertJsonValidationErrors(['title', 'description', 'field']);

        foreach ([$this->mhs[2], $this->koor, $this->d1] as $user) {
            Sanctum::actingAs($user, ['modul1:*']);
            $this->postJson("/api/v1/groups/{$this->group}/title-proposals", proposalBody())->assertForbidden();
        }
        $this->postJson('/api/v1/groups/999999/title-proposals', proposalBody())->assertNotFound();
    });

    it('riwayat usulan kelompok: anggota dan Koordinator boleh; mahasiswa lain dan dosen 403', function () {
        submitProposal($this);

        foreach ([$this->mhs[1], $this->koor] as $user) {
            Sanctum::actingAs($user, ['modul1:*']);
            $this->getJson("/api/v1/groups/{$this->group}/title-proposals")->assertOk()->assertJsonCount(1, 'data');
        }
        foreach ([$this->mhs[2], $this->d1, $this->koorTe] as $user) {
            Sanctum::actingAs($user, ['modul1:*']);
            $this->getJson("/api/v1/groups/{$this->group}/title-proposals")->assertForbidden();
        }
    });

    it('dosen melihat usulan menunggu di prodinya tanpa identitas kelompok (AC5)', function () {
        $id = submitProposal($this);

        Sanctum::actingAs($this->d1, ['modul1:*']);
        $res = $this->getJson('/api/v1/title-proposals')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Sistem Deteksi Penyakit Daun Kopi');
        expect($res->json('data.0'))->not->toHaveKeys(['group_id', 'submitted_by']);
        $this->getJson("/api/v1/title-proposals/$id")->assertOk()->assertJsonMissingPath('data.submitted_by');

        Sanctum::actingAs($this->dTe, ['modul1:*']);
        $this->getJson('/api/v1/title-proposals')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/title-proposals/$id")->assertForbidden();

        Sanctum::actingAs($this->mhs[0], ['modul1:*']);
        $this->getJson('/api/v1/title-proposals')->assertForbidden();
        $this->getJson("/api/v1/title-proposals/$id")->assertOk()->assertJsonPath('data.submitted_by.id', $this->mhs[0]->id);
    });

    it('klaim dosen (AC3): selected; klaim kedua 409; dosen prodi lain 403; hilang dari daftar menunggu', function () {
        $id = submitProposal($this);

        claimAs($this, $this->d1, $id)->assertOk()->assertJsonPath('data.status', 'selected')->assertJsonPath('data.claimed_by_me', true);
        claimAs($this, $this->d2, $id)->assertConflict()->assertJsonPath('reasons.0.code', 'proposal_taken');
        claimAs($this, $this->dTe, $id)->assertForbidden();

        Sanctum::actingAs($this->d2, ['modul1:*']);
        $this->getJson('/api/v1/title-proposals')->assertOk()->assertJsonCount(0, 'data');
    });

    it('tolak dosen (AC4): alasan wajib; usulan rejected; kelompok bisa mengajukan lagi', function () {
        $id = submitProposal($this);

        Sanctum::actingAs($this->d1, ['modul1:*']);
        $this->postJson("/api/v1/title-proposals/$id/decline", [])->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->postJson("/api/v1/title-proposals/$id/decline", ['reason' => 'Ruang lingkup terlalu luas'])
            ->assertOk()->assertJsonPath('data.status', 'rejected');
        $this->postJson("/api/v1/title-proposals/$id/claim")->assertConflict();

        $newId = submitProposal($this, null, ['title' => 'Aplikasi Presensi Berbasis QR Code']);
        expect($newId)->not->toBe($id);

        Sanctum::actingAs($this->mhs[0], ['modul1:*']);
        $this->getJson("/api/v1/groups/{$this->group}/title-proposals")->assertOk()
            ->assertJsonPath('data.0.id', $newId)->assertJsonPath('data.1.rejection_reason', 'Ruang lingkup terlalu luas');
    });
});

describe('validasi pembimbing (M03-04)', function () {
    it('antrean validasi hanya usulan selected di prodi Koordinator; dosen 403', function () {
        $id = submitProposal($this);
        submitProposal($this, $this->group2, ['title' => 'Judul Kelompok Dua Yang Belum Diambil']);
        claimAs($this, $this->d1, $id)->assertOk();

        Sanctum::actingAs($this->koor, ['modul1:*']);
        $this->getJson('/api/v1/supervisor-validations')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $id)->assertJsonPath('data.0.selected_by.id', $this->d1->id);

        Sanctum::actingAs($this->koorTe, ['modul1:*']);
        $this->getJson('/api/v1/supervisor-validations')->assertOk()->assertJsonCount(0, 'data');

        Sanctum::actingAs($this->d1, ['modul1:*']);
        $this->getJson('/api/v1/supervisor-validations')->assertForbidden();
    });

    it('setujui (AC1, AC3): pengambil = Pembimbing 1 belum publik, Pembimbing 2 opsional, judul kelompok terisi', function () {
        $id = submitProposal($this);
        claimAs($this, $this->d1, $id)->assertOk();

        Sanctum::actingAs($this->koorTe, ['modul1:*']);
        $this->postJson("/api/v1/title-proposals/$id/approve-supervisor")->assertForbidden();

        Sanctum::actingAs($this->koor, ['modul1:*']);
        $this->postJson("/api/v1/title-proposals/$id/approve-supervisor", ['secondary_supervisor_id' => $this->d2->id])
            ->assertOk()->assertJsonPath('data.status', 'approved');

        $group = DB::table('ta_groups')->find($this->group);
        expect($group->current_title)->toBe('Sistem Deteksi Penyakit Daun Kopi')
            ->and($group->room_stage)->toBe('b')
            ->and((bool) $group->is_published)->toBeFalse()
            ->and(DB::table('group_lecturers')->where('ta_group_id', $this->group)->where('is_active', true)->orderBy('role')->get(['lecturer_id', 'role', 'source_proposal_id'])->map(fn ($r) => (array) $r)->all())
            ->toBe([
                ['lecturer_id' => $this->d1->id, 'role' => 'supervisor_1', 'source_proposal_id' => $id],
                ['lecturer_id' => $this->d2->id, 'role' => 'supervisor_2', 'source_proposal_id' => null],
            ]);

        // belum publik → peran pembimbing belum dihitung gate
        expect(app(GroupAccessGate::class)->isPrimarySupervisor($this->group, $this->d1->id))->toBeFalse();

        $this->postJson("/api/v1/title-proposals/$id/approve-supervisor")->assertConflict()->assertJsonPath('reasons.0.code', 'proposal_not_selected');
    });

    it('setujui gagal: P2 = P1 → 409, P2 prodi lain → 422; usulan tetap selected (transaksi)', function () {
        $id = submitProposal($this);
        claimAs($this, $this->d1, $id)->assertOk();
        Sanctum::actingAs($this->koor, ['modul1:*']);

        $this->postJson("/api/v1/title-proposals/$id/approve-supervisor", ['secondary_supervisor_id' => $this->d1->id])
            ->assertConflict()->assertJsonPath('reasons.0.code', 'same_supervisor');
        $this->postJson("/api/v1/title-proposals/$id/approve-supervisor", ['secondary_supervisor_id' => $this->dTe->id])
            ->assertUnprocessable()->assertJsonValidationErrors('secondary_id');

        expect(DB::table('title_proposals')->where('id', $id)->value('status'))->toBe('selected')
            ->and(DB::table('group_lecturers')->where('ta_group_id', $this->group)->exists())->toBeFalse()
            ->and(DB::table('ta_groups')->where('id', $this->group)->value('current_title'))->toBeNull();
    });

    it('tolak pilihan dosen (AC2): catatan wajib; kembali pending_lecturer dan bisa diambil dosen lain', function () {
        $id = submitProposal($this);
        claimAs($this, $this->d1, $id)->assertOk();

        Sanctum::actingAs($this->koor, ['modul1:*']);
        $this->postJson("/api/v1/title-proposals/$id/reject-supervisor", [])->assertUnprocessable()->assertJsonValidationErrors('note');
        $this->postJson("/api/v1/title-proposals/$id/reject-supervisor", ['note' => 'Bidang tidak sesuai keahlian'])
            ->assertOk()->assertJsonPath('data.status', 'pending_lecturer')
            ->assertJsonPath('data.selected_by', null)
            ->assertJsonPath('data.validation_note', 'Bidang tidak sesuai keahlian');

        claimAs($this, $this->d2, $id)->assertOk()->assertJsonPath('data.status', 'selected');
    });
});

describe('penetapan dan publikasi pembimbing (M03-04, Grouping)', function () {
    it('publikasi (AC4): tanpa Pembimbing 1 → 409; setelah disetujui → publik, tahap c, peran aktif, notifikasi', function () {
        $spy = Mockery::spy(NotificationService::class);
        app()->instance(NotificationService::class, $spy);

        Sanctum::actingAs($this->koor, ['modul1:*']);
        $this->postJson("/api/v1/groups/{$this->group}/supervisors/publish")
            ->assertConflict()->assertJsonPath('reasons.0.code', 'supervisor_missing');

        $id = submitProposal($this);
        claimAs($this, $this->d1, $id)->assertOk();
        Sanctum::actingAs($this->koor, ['modul1:*']);
        $this->postJson("/api/v1/title-proposals/$id/approve-supervisor")->assertOk();

        Sanctum::actingAs($this->koorTe, ['modul1:*']);
        $this->postJson("/api/v1/groups/{$this->group}/supervisors/publish")->assertForbidden();

        Sanctum::actingAs($this->koor, ['modul1:*']);
        $this->postJson("/api/v1/groups/{$this->group}/supervisors/publish")
            ->assertOk()
            ->assertJsonPath('data.supervisors_published', true)
            ->assertJsonPath('data.room_stage', 'c')
            ->assertJsonPath('data.lecturers.0.lecturer_id', $this->d1->id)
            ->assertJsonPath('data.lecturers.0.role', 'primary_supervisor');

        expect(app(GroupAccessGate::class)->isPrimarySupervisor($this->group, $this->d1->id))->toBeTrue();
        $spy->shouldHaveReceived('notifyGroup')->withArgs(fn (int $g, array $roles, NotificationData $d) => $g === $this->group
            && $d->type === 'supervisors_published' && in_array(GroupRole::PrimarySupervisor, $roles, true))->once();
        $spy->shouldHaveReceived('notifyGroup')->withArgs(fn (int $g, array $r, NotificationData $d) => $d->type === 'title_approved')->once();

        // pemetaan yang dipublikasikan: semua pengguna prodi itu
        Sanctum::actingAs($this->d2, ['modul1:*']);
        $this->getJson('/api/v1/supervisor-mappings')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $this->group);
        Sanctum::actingAs($this->dTe, ['modul1:*']);
        $this->getJson('/api/v1/supervisor-mappings')->assertOk()->assertJsonCount(0, 'data');
    });

    it('penetapan langsung PUT /supervisors: berhasil; P1 = P2 409; dosen nonaktif 422; setelah publikasi 409', function () {
        Sanctum::actingAs($this->koor, ['modul1:*']);
        $url = "/api/v1/groups/{$this->group}/supervisors";

        $this->putJson($url, ['primary_id' => $this->d1->id, 'secondary_id' => $this->d1->id])->assertConflict();
        $this->d2->forceFill(['is_active' => false])->save();
        $this->putJson($url, ['primary_id' => $this->d2->id])->assertUnprocessable()->assertJsonValidationErrors('primary_id');
        $this->putJson($url, ['primary_id' => $this->mhs[3]->id])->assertUnprocessable();

        $this->putJson($url, ['primary_id' => $this->d1->id])->assertOk();
        $this->putJson($url, ['primary_id' => $this->d1->id])->assertOk(); // ganti: baris lama dicabut, bukan dihapus
        expect(DB::table('group_lecturers')->where('ta_group_id', $this->group)->where('is_active', true)->count())->toBe(1)
            ->and(DB::table('group_lecturers')->where('ta_group_id', $this->group)->where('is_active', false)->whereNotNull('revoked_at')->count())->toBe(1);

        $this->postJson("/api/v1/groups/{$this->group}/supervisors/publish")->assertOk();
        $this->putJson($url, ['primary_id' => $this->d1->id])->assertConflict()->assertJsonPath('reasons.0.code', 'supervisors_published');

        Sanctum::actingAs($this->koorTe, ['modul1:*']);
        $this->putJson("/api/v1/groups/{$this->group2}/supervisors", ['primary_id' => $this->d1->id])->assertForbidden();
    });

    it('publikasi massal melaporkan kelompok yang belum siap', function () {
        Sanctum::actingAs($this->koor, ['modul1:*']);
        $this->putJson("/api/v1/groups/{$this->group}/supervisors", ['primary_id' => $this->d1->id])->assertOk();

        $this->postJson('/api/v1/supervisor-mappings/publish', ['group_ids' => [$this->group, $this->group2, 999999]])
            ->assertOk()
            ->assertJsonPath('data.published', [$this->group])
            ->assertJsonPath('data.skipped.0.group_id', $this->group2)
            ->assertJsonPath('data.skipped.0.code', 'supervisor_missing')
            ->assertJsonPath('data.skipped.1.code', 'group_not_found');

        Sanctum::actingAs($this->d1, ['modul1:*']);
        $this->postJson('/api/v1/supervisor-mappings/publish', ['group_ids' => [$this->group2]])->assertForbidden();
    });
});

describe('halaman Livewire', function () {
    it('akses halaman per peran', function () {
        $this->actingAs($this->mhs[0])->get("/kelompok/{$this->group}/judul")->assertOk()->assertSeeLivewire(GroupTitle::class);
        $this->actingAs($this->koor)->get("/kelompok/{$this->group}/judul")->assertOk();
        $this->actingAs($this->mhs[2])->get("/kelompok/{$this->group}/judul")->assertForbidden();
        $this->actingAs($this->d1)->get('/usulan-judul')->assertOk()->assertSeeLivewire(LecturerProposals::class);
        $this->actingAs($this->mhs[0])->get('/usulan-judul')->assertForbidden();
        $this->actingAs($this->koor)->get('/penetapan-pembimbing')->assertOk()->assertSeeLivewire(SupervisorValidations::class);
        $this->actingAs($this->d1)->get('/penetapan-pembimbing')->assertForbidden();
    });

    it('alur penuh lewat UI: ajukan → ambil → setujui → publikasikan', function () {
        $this->actingAs($this->mhs[0]);
        Livewire::test(GroupTitle::class, ['groupId' => $this->group])
            ->call('submit')->assertHasErrors(['title', 'description', 'field', 'proposal'])
            ->set('title', 'Sistem Deteksi Penyakit Daun Kopi')
            ->set('description', 'Klasifikasi citra daun kopi memakai CNN untuk petani.')
            ->set('field', 'Kecerdasan Buatan')
            ->set('proposal', proposalPdf())
            ->call('submit')->assertHasNoErrors()
            ->assertSee('Menunggu dosen')
            ->assertDontSee('Ajukan usulan judul');
        $id = (int) DB::table('title_proposals')->where('ta_group_id', $this->group)->value('id');

        $this->actingAs($this->d1);
        Livewire::test(LecturerProposals::class)
            ->assertSee('Sistem Deteksi Penyakit Daun Kopi')
            ->assertSee(app(GroupAccessGate::class)->summary($this->group)->officialCode)
            ->call('claim', $id)
            ->assertSet('notice', 'Usulan "Sistem Deteksi Penyakit Daun Kopi" Anda setujui. Menunggu validasi Koordinator TA.')
            ->assertSee('Menunggu validasi Koordinator');

        $this->actingAs($this->koor);
        Livewire::test(SupervisorValidations::class)
            ->assertSee('TAIF-1')
            ->set("secondary.$id", (string) $this->d2->id)
            ->call('approve', $id)
            ->assertSet('problems', []);
        expect(DB::table('title_proposals')->where('id', $id)->value('status'))->toBe('approved');

        Livewire::test(Groups::class)
            ->assertSee('Publikasikan pembimbing')
            ->call('publish', $this->group)
            ->assertSet('notice', 'Pembimbing kelompok TAIF-1 dipublikasikan.');
        expect((bool) DB::table('ta_groups')->where('id', $this->group)->value('is_published'))->toBeTrue();
    });

    it('dosen menolak lewat UI dengan alasan wajib', function () {
        $id = submitProposal($this);
        $this->actingAs($this->d1);

        Livewire::test(LecturerProposals::class)
            ->call('startDecline', $id)
            ->call('decline')->assertHasErrors('reason')
            ->set('reason', 'Topik sudah banyak dikerjakan')
            ->call('decline')
            ->assertSet('decliningId', null);
        expect(DB::table('title_proposals')->where('id', $id)->value('status'))->toBe('rejected');

        $this->actingAs($this->dTe);
        Livewire::test(LecturerProposals::class)->call('claim', $id)->assertForbidden();
    });
});
