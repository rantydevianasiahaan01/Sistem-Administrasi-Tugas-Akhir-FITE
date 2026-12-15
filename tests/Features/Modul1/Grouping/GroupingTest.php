<?php

declare(strict_types=1);

// Grouping — FR-M03-02 (pembentukan kelompok dari mahasiswa Layak, batas anggota, satu
// kelompok aktif per mahasiswa) dan FR-M03-10 (penamaan TA<kode>-<n>, usulan nama berikutnya),
// GroupAccessGate asli, binding {group} (Spesifikasi Kontrak §2.5), halaman Livewire.
// Acuan: Route API v3 §7.1.

use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Models\AccountType;
use App\Modules\Modul1\Features\Grouping\Livewire\CreateGroup;
use App\Modules\Modul1\Features\Grouping\Livewire\Groups;
use App\Modules\Modul1\Features\Grouping\Models\Group;
use App\Modules\Modul1\Features\Grouping\Services\DatabaseGroupAccessGate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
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
    $this->baaf = Seed::user(AccountType::Baaf);
    $this->dosen = Seed::user(AccountType::Lecturer, $this->if);
    $this->dosen2 = Seed::user(AccountType::Lecturer, $this->if);

    // 5 mahasiswa Layak + 1 masih menunggu verifikasi
    $this->mhs = collect(range(1, 5))->map(function () {
        $s = Seed::user(AccountType::Student, $this->if);
        Seed::registration($s->id, $this->period, [], 'eligible');

        return $s;
    })->all();
    $this->pending = Seed::user(AccountType::Student, $this->if);
    Seed::registration($this->pending->id, $this->period, [], 'pending');
});

/** @param list<int> $ids */
function groupBody(array $ids, string $name = 'TAIF-1'): array
{
    return ['name' => $name, 'member_ids' => $ids];
}

function createGroupAs($test, array $ids, string $name = 'TAIF-1'): int
{
    Sanctum::actingAs($test->koor, ['modul1:*']);

    $id = (int) $test->postJson('/api/v1/groups', groupBody($ids, $name))->assertCreated()->json('data.id');
    $test->postJson("/api/v1/groups/$id/publish")->assertOk(); // kelompok baru Draf sampai dipublikasikan

    return $id;
}

function publishWithSupervisors(int $groupId, int $primary, int $secondary, int $by): void
{
    foreach ([[$primary, 'supervisor_1'], [$secondary, 'supervisor_2']] as [$lecturer, $role]) {
        DB::table('group_lecturers')->insert([
            'ta_group_id' => $groupId, 'lecturer_id' => $lecturer, 'role' => $role, 'assigned_by' => $by,
            'assigned_at' => now(), 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
    DB::table('ta_groups')->where('id', $groupId)->update(['is_published' => true, 'published_at' => now()]);
}

describe('penamaan (M03-10)', function () {
    it('usulan nama berikutnya TAIF-1, lalu TAIF-2 setelah kelompok pertama dibentuk', function () {
        Sanctum::actingAs($this->koor, ['modul1:*']);
        $this->getJson('/api/v1/groups/next-name')->assertOk()
            ->assertJsonPath('data.name', 'TAIF-1')->assertJsonPath('data.period_id', $this->period);

        createGroupAs($this, [$this->mhs[0]->id]);

        $this->getJson('/api/v1/groups/next-name')->assertOk()->assertJsonPath('data.name', 'TAIF-2');
    });

    it('kode prodi tanpa jenjang: S1SI → TASI-1', function () {
        $si = (int) DB::table('study_programs')->insertGetId([
            'code' => 'S1SI', 'name' => 'S1 Sistem Informasi', 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        Seed::period($si);
        Sanctum::actingAs(Seed::user(AccountType::Coordinator, $si), ['modul1:*']);

        $this->getJson('/api/v1/groups/next-name')->assertOk()->assertJsonPath('data.name', 'TASI-1');
    });

    it('nama salah format → 422; huruf kecil dinormalkan; nama sudah dipakai → 409', function () {
        Sanctum::actingAs($this->koor, ['modul1:*']);

        $this->postJson('/api/v1/groups', groupBody([$this->mhs[0]->id], 'Kelompok 1'))
            ->assertUnprocessable()->assertJsonValidationErrors('name')
            ->assertJsonPath('errors.name.0', 'Nama kelompok harus berformat TAIF-<nomor>, mis. TAIF-1.');
        $this->postJson('/api/v1/groups', groupBody([$this->mhs[0]->id], 'TASI-1'))->assertUnprocessable();

        $this->postJson('/api/v1/groups', groupBody([$this->mhs[0]->id], 'taif-1'))
            ->assertCreated()->assertJsonPath('data.name', 'TAIF-1');

        $this->postJson('/api/v1/groups', groupBody([$this->mhs[1]->id], 'TAIF-1'))
            ->assertConflict()->assertJsonPath('reasons.0.code', 'group_name_taken');
    });
});

describe('pembentukan kelompok (M03-02)', function () {
    it('mahasiswa tersedia = Layak dan belum berkelompok', function () {
        Sanctum::actingAs($this->koor, ['modul1:*']);
        $ids = fn () => collect($this->getJson('/api/v1/groups/available-students')->assertOk()->json('data'))->pluck('student_id')->all();

        expect($ids())->toEqualCanonicalizing(array_map(fn ($s) => $s->id, $this->mhs))
            ->and($ids())->not->toContain($this->pending->id);

        createGroupAs($this, [$this->mhs[0]->id, $this->mhs[1]->id]);

        expect($ids())->toEqualCanonicalizing([$this->mhs[2]->id, $this->mhs[3]->id, $this->mhs[4]->id]);
    });

    it('Koordinator membentuk kelompok: 201, kode resmi, snapshot konfigurasi (BR-36)', function () {
        Sanctum::actingAs($this->koor, ['modul1:*']);

        $res = $this->postJson('/api/v1/groups', groupBody([$this->mhs[0]->id, $this->mhs[1]->id, $this->mhs[2]->id]))
            ->assertCreated()
            ->assertJsonPath('data.name', 'TAIF-1')
            ->assertJsonPath('data.official_code', 'TAIF-2026/2027-01')
            ->assertJsonPath('data.period_id', $this->period)
            ->assertJsonPath('data.room_stage', 'a')
            ->assertJsonPath('data.supervisors_published', false)
            ->assertJsonCount(3, 'data.members')
            ->assertJsonPath('data.lecturers', []);

        $row = DB::table('ta_groups')->find($res->json('data.id'));
        $snapshot = json_decode($row->config_snapshot, true);
        expect($row->config_version)->toBe(1)
            ->and($row->sequence_number)->toBe(1)
            ->and($row->created_by)->toBe($this->koor->id)
            ->and($snapshot['parameters']['max_group_members'])->toBe(3)
            ->and(DB::table('group_members')->where('ta_group_id', $row->id)->pluck('ta_registration_id')->all())
            ->toEqualCanonicalizing(DB::table('ta_registrations')->whereIn('student_id', [$this->mhs[0]->id, $this->mhs[1]->id, $this->mhs[2]->id])->pluck('id')->all());
    });

    it('validasi: melebihi batas anggota, belum Layak, tanpa anggota → 422', function () {
        Sanctum::actingAs($this->koor, ['modul1:*']);

        $this->postJson('/api/v1/groups', groupBody(array_map(fn ($s) => $s->id, array_slice($this->mhs, 0, 4))))
            ->assertUnprocessable()->assertJsonPath('errors.member_ids.0', 'Anggota kelompok paling banyak 3 mahasiswa.');

        $this->postJson('/api/v1/groups', groupBody([$this->mhs[0]->id, $this->pending->id]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.member_ids.0', 'Mahasiswa belum dinyatakan layak pada periode ini.');

        $this->postJson('/api/v1/groups', groupBody([]))->assertUnprocessable()->assertJsonValidationErrors('member_ids');

        expect(Group::query()->count())->toBe(0);
    });

    it('mahasiswa yang sudah berkelompok → 409 dengan student_id', function () {
        createGroupAs($this, [$this->mhs[0]->id]);

        $this->postJson('/api/v1/groups', groupBody([$this->mhs[0]->id, $this->mhs[1]->id], 'TAIF-2'))
            ->assertConflict()
            ->assertJsonPath('reasons.0.code', 'student_already_grouped')
            ->assertJsonPath('reasons.0.student_id', $this->mhs[0]->id);
    });

    it('prodi tanpa periode aktif → 409 no_active_period', function () {
        DB::table('academic_periods')->where('id', $this->period)->update(['status' => 'inactive']);
        Sanctum::actingAs($this->koor, ['modul1:*']);

        $this->getJson('/api/v1/groups/next-name')->assertConflict()->assertJsonPath('reasons.0.code', 'no_active_period');
        $this->postJson('/api/v1/groups', groupBody([$this->mhs[0]->id]))->assertConflict();
    });

    it('hanya Koordinator yang boleh membentuk kelompok (Dosen, Mahasiswa, BAAF → 403)', function () {
        foreach ([$this->dosen, $this->mhs[0], $this->baaf] as $user) {
            Sanctum::actingAs($user, ['modul1:*']);
            $this->postJson('/api/v1/groups', groupBody([$this->mhs[1]->id]))->assertForbidden();
            $this->getJson('/api/v1/groups/next-name')->assertForbidden();
            $this->getJson('/api/v1/groups/available-students')->assertForbidden();
        }
    });
});

describe('daftar, detail, ubah, hapus', function () {
    it('daftar: Koordinator hanya prodinya, BAAF semua + filter prodi, Dosen 403', function () {
        createGroupAs($this, [$this->mhs[0]->id]);
        $tePeriod = Seed::period($this->te);
        Seed::group($this->te, $tePeriod, $this->koorTe->id, ['version' => 1], 'TATE-1');

        Sanctum::actingAs($this->koor, ['modul1:*']);
        $this->getJson('/api/v1/groups')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'TAIF-1');
        $this->getJson("/api/v1/groups?period_id={$tePeriod}")->assertOk()->assertJsonCount(0, 'data');

        Sanctum::actingAs($this->baaf, ['modul1:*']);
        $this->getJson('/api/v1/groups')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson("/api/v1/groups?filter[study_program_id]={$this->te}")->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'TATE-1');

        Sanctum::actingAs($this->dosen, ['modul1:*']);
        $this->getJson('/api/v1/groups')->assertForbidden();
    });

    it('detail: anggota, Koordinator prodi, BAAF boleh; mahasiswa lain dan Koordinator prodi lain 403; tidak ada 404', function () {
        $id = createGroupAs($this, [$this->mhs[0]->id]);

        foreach ([$this->mhs[0], $this->koor, $this->baaf] as $user) {
            Sanctum::actingAs($user, ['modul1:*']);
            $this->getJson("/api/v1/groups/$id")->assertOk()->assertJsonPath('data.members.0.student_id', $this->mhs[0]->id);
        }
        foreach ([$this->mhs[1], $this->koorTe, $this->dosen] as $user) {
            Sanctum::actingAs($user, ['modul1:*']);
            $this->getJson("/api/v1/groups/$id")->assertForbidden();
        }
        $this->getJson('/api/v1/groups/999999')->assertNotFound();
    });

    it('ubah nama dan anggota sebelum publikasi; anggota keluar tersedia lagi', function () {
        $id = createGroupAs($this, [$this->mhs[0]->id, $this->mhs[1]->id]);

        $this->putJson("/api/v1/groups/$id", groupBody([$this->mhs[1]->id, $this->mhs[2]->id], 'TAIF-3'))
            ->assertOk()
            ->assertJsonPath('data.name', 'TAIF-3')
            ->assertJsonPath('data.official_code', 'TAIF-2026/2027-03')
            ->assertJsonCount(2, 'data.members');

        $left = DB::table('group_members')->where('ta_group_id', $id)->where('student_id', $this->mhs[0]->id)->first();
        expect($left->is_active)->toBeFalse()->and($left->left_at)->not->toBeNull();
        expect(collect($this->getJson('/api/v1/groups/available-students')->json('data'))->pluck('student_id'))
            ->toContain($this->mhs[0]->id);

        // masuk lagi: baris lama diaktifkan kembali (UNIQUE ta_group_id, student_id)
        $this->putJson("/api/v1/groups/$id", groupBody([$this->mhs[0]->id, $this->mhs[1]->id], 'TAIF-3'))->assertOk();
        expect(DB::table('group_members')->where('ta_group_id', $id)->where('is_active', true)->count())->toBe(2);

        Sanctum::actingAs($this->koorTe, ['modul1:*']);
        $this->putJson("/api/v1/groups/$id", groupBody([$this->mhs[0]->id], 'TAIF-3'))->assertForbidden();
    });

    it('ubah setelah pembimbing dipublikasikan → 409', function () {
        $id = createGroupAs($this, [$this->mhs[0]->id]);
        publishWithSupervisors($id, $this->dosen->id, $this->dosen2->id, $this->koor->id);

        $this->putJson("/api/v1/groups/$id", groupBody([$this->mhs[0]->id, $this->mhs[1]->id]))
            ->assertConflict()->assertJsonPath('reasons.0.code', 'supervisors_published');
    });

    it('hapus 204; 409 bila sudah ada usulan judul; Koordinator prodi lain 403', function () {
        $id = createGroupAs($this, [$this->mhs[0]->id]);
        $id2 = createGroupAs($this, [$this->mhs[1]->id], 'TAIF-2');
        DB::table('title_proposals')->insert([
            'ta_group_id' => $id2, 'title' => 'Judul', 'description' => 'Deskripsi', 'field' => 'AI',
            'submitted_by' => $this->mhs[1]->id, 'submitted_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        Sanctum::actingAs($this->koorTe, ['modul1:*']);
        $this->deleteJson("/api/v1/groups/$id")->assertForbidden();

        Sanctum::actingAs($this->koor, ['modul1:*']);
        $this->deleteJson("/api/v1/groups/$id2")->assertConflict()->assertJsonPath('reasons.0.code', 'group_has_proposal');
        $this->deleteJson("/api/v1/groups/$id")->assertNoContent();

        expect(Group::query()->find($id))->toBeNull()
            ->and(DB::table('group_members')->where('ta_group_id', $id)->exists())->toBeFalse();
    });
});

describe('GroupAccessGate asli', function () {
    it('terikat sebagai implementasi kontrak', function () {
        expect(app(GroupAccessGate::class))->toBeInstanceOf(DatabaseGroupAccessGate::class);
    });

    it('peran pembimbing baru dihitung setelah publikasi; Koordinator prodi dan BAAF dikenali', function () {
        $id = createGroupAs($this, [$this->mhs[0]->id]);
        DB::table('group_lecturers')->insert([
            'ta_group_id' => $id, 'lecturer_id' => $this->dosen->id, 'role' => 'supervisor_1', 'assigned_by' => $this->koor->id,
            'assigned_at' => now(), 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $gate = app(GroupAccessGate::class);

        expect($gate->rolesIn($id, $this->mhs[0]->id))->toBe([GroupRole::Member])
            ->and($gate->rolesIn($id, $this->dosen->id))->toBe([])
            ->and($gate->summary($id)->lecturers)->toBe([])
            ->and($gate->rolesIn($id, $this->koor->id))->toBe([GroupRole::Coordinator])
            ->and($gate->rolesIn($id, $this->koorTe->id))->toBe([])
            ->and($gate->rolesIn($id, $this->baaf->id))->toBe([GroupRole::Baaf])
            ->and($gate->summariesFor($this->dosen->id))->toBe([]);

        DB::table('ta_groups')->where('id', $id)->update(['is_published' => true]);

        expect($gate->isPrimarySupervisor($id, $this->dosen->id))->toBeTrue()
            ->and($gate->isSecondarySupervisor($id, $this->dosen->id))->toBeFalse()
            ->and($gate->summary($id)->lecturers[0]->role)->toBe(GroupRole::PrimarySupervisor)
            ->and(array_map(fn ($s) => $s->id, $gate->summariesFor($this->dosen->id)))->toBe([$id])
            ->and($gate->summariesFor($this->mhs[0]->id, $this->period + 1))->toBe([]);
    });

    it('pembimbing yang dipublikasikan boleh melihat detail kelompok', function () {
        $id = createGroupAs($this, [$this->mhs[0]->id]);
        publishWithSupervisors($id, $this->dosen->id, $this->dosen2->id, $this->koor->id);

        Sanctum::actingAs($this->dosen2, ['modul1:*']);
        $this->getJson("/api/v1/groups/$id")->assertOk()
            ->assertJsonPath('data.supervisors_published', true)
            ->assertJsonPath('data.lecturers.1.role', 'secondary_supervisor');
    });

    it('/me memakai data kelompok asli untuk mahasiswa', function () {
        $id = createGroupAs($this, [$this->mhs[0]->id]);

        Sanctum::actingAs($this->mhs[0], ['modul1:*']);
        $this->getJson('/api/v1/me')->assertOk()
            ->assertJsonPath('data.group.id', $id)
            ->assertJsonPath('data.group.official_code', 'TAIF-2026/2027-01');
    });
});

describe('binding {group} (Spesifikasi Kontrak §2.5)', function () {
    it('route Modul 2 menerima GroupSummary, route Modul 1 menerima model; tidak ada → 404', function () {
        Route::middleware('api')->get('api/v1/uji-m2/groups/{group}', fn (GroupSummary $group) => ['type' => 'summary', 'name' => $group->name])
            ->name('api.v1.m2.uji-group');
        Route::middleware('api')->get('api/v1/uji-m1/groups/{group}', fn (Group $group) => ['type' => 'model', 'name' => $group->name])
            ->name('api.v1.m1.uji-group');
        $id = createGroupAs($this, [$this->mhs[0]->id]);

        $this->getJson("/api/v1/uji-m2/groups/$id")->assertOk()->assertJson(['type' => 'summary', 'name' => 'TAIF-1']);
        $this->getJson("/api/v1/uji-m1/groups/$id")->assertOk()->assertJson(['type' => 'model', 'name' => 'TAIF-1']);
        $this->getJson('/api/v1/uji-m2/groups/999999')->assertNotFound();
        $this->getJson('/api/v1/uji-m1/groups/abc')->assertNotFound();
    });
});

describe('halaman Livewire', function () {
    it('akses halaman: Koordinator dan BAAF boleh /kelompok, hanya Koordinator /kelompok/buat', function () {
        $this->actingAs($this->koor)->get('/kelompok')->assertOk()->assertSeeLivewire(Groups::class);
        $this->actingAs($this->koor)->get('/kelompok/buat')->assertOk()->assertSeeLivewire(CreateGroup::class);
        $this->actingAs($this->baaf)->get('/kelompok')->assertOk();
        $this->actingAs($this->baaf)->get('/kelompok/buat')->assertForbidden();
        $this->actingAs($this->mhs[0])->get('/kelompok')->assertForbidden();
    });

    it('form terisi usulan nama; membentuk kelompok; validasi tampil', function () {
        $this->actingAs($this->koor);

        Livewire::test(CreateGroup::class)
            ->assertSet('name', 'TAIF-1')
            ->assertSee($this->mhs[0]->name)
            ->assertDontSee($this->pending->name)
            ->call('save')
            ->assertHasErrors(['memberIds' => 'required'])
            ->set('memberIds', [(string) $this->mhs[0]->id, (string) $this->mhs[1]->id])
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('notice', 'Kelompok TAIF-1 (TAIF-2026/2027-01) disimpan sebagai Draf. Tekan Publikasikan agar anggota dapat melihatnya.')
            ->assertSet('name', 'TAIF-2')
            ->assertSet('memberIds', [])
            ->set('memberIds', [(string) $this->mhs[2]->id])
            ->set('name', 'Kelompok 2')
            ->call('save')
            ->assertHasErrors('name');

        expect(Group::query()->where('name', 'TAIF-1')->exists())->toBeTrue();
    });

    it('daftar menampilkan kelompok dan menolak hapus yang sudah punya usulan', function () {
        $id = createGroupAs($this, [$this->mhs[0]->id]);
        DB::table('title_proposals')->insert([
            'ta_group_id' => $id, 'title' => 'Judul', 'description' => 'D', 'field' => 'AI',
            'submitted_by' => $this->mhs[0]->id, 'submitted_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->actingAs($this->koor);

        Livewire::test(Groups::class)
            ->assertSee('TAIF-1')
            ->assertSee('TAIF-2026/2027-01')
            ->call('delete', $id)
            ->assertSet('problems', ['Kelompok TAIF-1 tidak dapat dihapus.', 'Kelompok sudah mengajukan usulan judul.']);

        $this->actingAs($this->koorTe);
        Livewire::test(Groups::class)->assertDontSee('TAIF-1')->call('delete', $id)->assertForbidden();
    });
});

// HTML v6 langkah 4 (12 Des 2026): kelompok baru berstatus Draf sampai Koordinator TA menekan Publikasikan.
describe('draf lalu publikasikan', function () {
    it('kelompok baru Draf: belum terlihat anggota; Publikasikan membuka akses dan memberi notifikasi', function () {
        Sanctum::actingAs($this->koor, ['modul1:*']);
        $id = (int) $this->postJson('/api/v1/groups', groupBody([$this->mhs[0]->id]))->assertCreated()->json('data.id');
        $gate = app(GroupAccessGate::class);

        expect(Group::query()->findOrFail($id)->isDraft())->toBeTrue()
            ->and($gate->isMember($id, $this->mhs[0]->id))->toBeFalse()
            ->and($gate->summariesFor($this->mhs[0]->id))->toBe([]);

        $this->actingAs($this->koor);
        Livewire::test(Groups::class)
            ->assertSee('Draf')->assertSee('Belum terlihat oleh anggota')->assertSee('Publikasikan kelompok TAIF-1?')
            ->call('publishGroup', $id)
            ->assertSet('notice', 'Kelompok TAIF-1 dipublikasikan. Anggota sudah dapat membuka menu Kelompok TA dan mengajukan usulan judul.')
            ->assertDontSee('Belum terlihat oleh anggota');

        $gate = app(GroupAccessGate::class);
        expect($gate->isMember($id, $this->mhs[0]->id))->toBeTrue()
            ->and(array_map(fn ($g) => $g->id, $gate->summariesFor($this->mhs[0]->id)))->toBe([$id])
            ->and(DB::table('notifications')->where('notifiable_id', $this->mhs[0]->id)->where('type', 'like', '%group_published%')->count())->toBe(1);

        // Publikasi ulang tidak mengubah apa pun (tanpa notifikasi ganda).
        Sanctum::actingAs($this->koor, ['modul1:*']);
        $this->postJson("/api/v1/groups/$id/publish")->assertOk();
        expect(DB::table('notifications')->where('notifiable_id', $this->mhs[0]->id)->where('type', 'like', '%group_published%')->count())->toBe(1);
    });

    it('hanya Koordinator TA prodi kelompok yang dapat mempublikasikan', function () {
        Sanctum::actingAs($this->koor, ['modul1:*']);
        $id = (int) $this->postJson('/api/v1/groups', groupBody([$this->mhs[0]->id]))->assertCreated()->json('data.id');

        foreach ([$this->koorTe, $this->mhs[0]] as $u) {
            Sanctum::actingAs($u, ['modul1:*']);
            $this->postJson("/api/v1/groups/$id/publish")->assertForbidden();
        }
        expect(Group::query()->findOrFail($id)->isDraft())->toBeTrue();
    });
});

it('DEF-M03-007: form Buat kelompok menampilkan pesan bila mahasiswa belum Layak atau anggota lebih dari 3', function () {
    $this->actingAs($this->koor);
    $ids = fn (array $users) => array_map(fn ($u) => (string) $u->id, $users);

    Livewire::test(CreateGroup::class)
        ->set('memberIds', $ids(array_slice($this->mhs, 0, 4)))->call('save')
        ->assertHasErrors('memberIds')->assertSee('Anggota kelompok paling banyak 3 mahasiswa.')
        ->set('memberIds', $ids([$this->pending]))->call('save')
        ->assertHasErrors('memberIds')->assertSee('Mahasiswa belum dinyatakan layak pada periode ini.');
    expect(Group::query()->count())->toBe(0);
});
