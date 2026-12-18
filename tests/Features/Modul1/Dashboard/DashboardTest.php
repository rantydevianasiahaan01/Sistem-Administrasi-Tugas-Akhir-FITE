<?php

declare(strict_types=1);

// Dashboard — FR-M00-14: Beranda per peran akun (MHS kelompok, DSN bimbingan/uji, KOOR antrean,
// BAAF ringkasan lintas prodi), timeline periode aktif, pengumuman (menyusul S5), kartu progres
// Modul 2 lewat AssessmentStatusProvider. Acuan: Route API v3 §4.5–4.6.

use App\Models\AccountType;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\Features\Modul1\Support\Seed;

beforeEach(function () {
    Seed::bindRealReaders();
    $this->if = Seed::program('IF');
    $this->te = Seed::program('TE');
    // Periode aktif ditambatkan ke hari ini agar timeline stabil kapan pun tes dijalankan.
    $this->period = (int) DB::table('academic_periods')->insertGetId([
        'study_program_id' => $this->if, 'name' => '2026/2027', 'semester' => 'odd',
        'start_date' => now()->subDays(60)->toDateString(), 'end_date' => now()->addDays(120)->toDateString(),
        'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
    ]);
    Seed::profile($this->if, $this->period);
    $this->sempro = Seed::stage($this->if, $this->period, 'Seminar Proposal', 1, 'ta_1');

    $this->koor = Seed::user(AccountType::Coordinator, $this->if);
    $this->baaf = Seed::user(AccountType::Baaf);
    $this->d1 = Seed::user(AccountType::Lecturer, $this->if);
    $this->d2 = Seed::user(AccountType::Lecturer, $this->if);
    $this->d3 = Seed::user(AccountType::Lecturer, $this->if);

    $this->mhs = collect(range(1, 4))->map(function () {
        $s = Seed::user(AccountType::Student, $this->if);
        Seed::registration($s->id, $this->period, [], 'eligible');

        return $s;
    })->all();
    $this->pending = Seed::user(AccountType::Student, $this->if);
    Seed::registration($this->pending->id, $this->period, [], 'pending');

    Sanctum::actingAs($this->koor, ['modul1:*']);
    $this->group = (int) $this->postJson('/api/v1/groups', ['name' => 'TAIF-1', 'member_ids' => [$this->mhs[0]->id, $this->mhs[1]->id]])
        ->assertCreated()->json('data.id');
    $this->postJson("/api/v1/groups/{$this->group}/publish")->assertOk();
});

function dashboardAs($test, $user)
{
    Sanctum::actingAs($user, ['modul1:*']);

    return $test->getJson('/api/v1/dashboard')->assertOk();
}

/** Ajukan → ambil (D1) → setujui (P2 = D2) → publikasikan. */
function publishedGroup($test): void
{
    Sanctum::actingAs($test->mhs[0], ['modul1:*']);
    $id = (int) $test->postJson("/api/v1/groups/{$test->group}/title-proposals", [
        'title' => 'Sistem Deteksi Penyakit Daun Kopi', 'description' => 'Klasifikasi citra daun kopi memakai CNN.', 'field' => 'Kecerdasan Buatan', 'proposal' => proposalPdf(),
    ])->assertCreated()->json('data.id');
    Sanctum::actingAs($test->d1, ['modul1:*']);
    $test->postJson("/api/v1/title-proposals/$id/claim")->assertOk();
    Sanctum::actingAs($test->koor, ['modul1:*']);
    $test->postJson("/api/v1/title-proposals/$id/approve-supervisor", ['secondary_supervisor_id' => $test->d2->id])->assertOk();
    $test->postJson("/api/v1/groups/{$test->group}/supervisors/publish")->assertOk();
}

function cardsOf($response): array
{
    return collect($response->json('data.cards'))->keyBy('key')->map(fn ($c) => $c['count'])->all();
}

describe('per peran', function () {
    it('mahasiswa: kartu kelompok (tahap, anggota, pembimbing) + kemajuan penilaian Modul 2', function () {
        dashboardAs($this, $this->mhs[0])
            ->assertJsonPath('data.role', 'mahasiswa')
            ->assertJsonPath('data.period.name', '2026/2027')
            ->assertJsonPath('data.period.semester_label', 'Ganjil')
            ->assertJsonPath('data.group.name', 'TAIF-1')
            ->assertJsonPath('data.group.official_code', 'TAIF-2026/2027-01')
            ->assertJsonPath('data.group.room_stage', 'a')
            ->assertJsonPath('data.group.lecturers', [])
            ->assertJsonPath('data.group.url', route('m1.groups.workspace', ['group' => $this->group]))
            ->assertJsonCount(2, 'data.group.members')
            ->assertJsonPath('data.assessments.0.name', 'Seminar Proposal')
            ->assertJsonPath('data.assessments.0.phase', 'not_started');

        publishedGroup($this);
        dashboardAs($this, $this->mhs[1])
            ->assertJsonPath('data.group.room_stage', 'c')
            ->assertJsonPath('data.group.current_title', 'Sistem Deteksi Penyakit Daun Kopi')
            ->assertJsonPath('data.group.lecturers.0.role_label', 'Pembimbing 1');
    });

    it('mahasiswa tanpa kelompok: group null', function () {
        dashboardAs($this, $this->mhs[3])->assertJsonPath('data.group', null)->assertJsonPath('data.assessments', []);
    });

    it('dosen: jumlah kelompok bimbingan/uji, daftar kelompok, usulan judul menunggu dosen', function () {
        $res = dashboardAs($this, $this->d1);
        expect(cardsOf($res))->toBe(['supervised_groups' => 0, 'examined_groups' => 0, 'pending_title_proposals' => 0]);

        publishedGroup($this);
        DB::table('group_lecturers')->insert([
            'ta_group_id' => $this->group, 'lecturer_id' => $this->d3->id, 'role' => 'examiner_1', 'assigned_by' => $this->koor->id,
            'assigned_at' => now(), 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $res = dashboardAs($this, $this->d1)
            ->assertJsonPath('data.groups.0.name', 'TAIF-1')
            ->assertJsonPath('data.groups.0.role_label', 'Pembimbing 1')
            ->assertJsonPath('data.cards.0.title', '1 kelompok bimbingan');
        expect(cardsOf($res)['supervised_groups'])->toBe(1);
        expect(cardsOf(dashboardAs($this, $this->d3)))->toMatchArray(['supervised_groups' => 0, 'examined_groups' => 1]);
    });

    it('koordinator: antrean pendaftaran, mahasiswa belum berkelompok, validasi pembimbing, siap publikasi', function () {
        expect(cardsOf(dashboardAs($this, $this->koor)))->toBe([
            'pending_registrations' => 1, 'ungrouped_students' => 2, 'awaiting_supervisor_validation' => 0, 'ready_to_publish' => 0,
        ]);

        Sanctum::actingAs($this->mhs[0], ['modul1:*']);
        $id = (int) $this->postJson("/api/v1/groups/{$this->group}/title-proposals", [
            'title' => 'Aplikasi Presensi Berbasis QR Code', 'description' => 'Presensi kuliah memakai kode QR dinamis.', 'field' => 'RPL', 'proposal' => proposalPdf(),
        ])->assertCreated()->json('data.id');
        Sanctum::actingAs($this->d1, ['modul1:*']);
        $this->postJson("/api/v1/title-proposals/$id/claim")->assertOk();
        expect(cardsOf(dashboardAs($this, $this->koor))['awaiting_supervisor_validation'])->toBe(1);

        $this->postJson("/api/v1/title-proposals/$id/approve-supervisor")->assertOk();
        $res = dashboardAs($this, $this->koor);
        expect(cardsOf($res))->toMatchArray(['awaiting_supervisor_validation' => 0, 'ready_to_publish' => 1]);
        expect(collect($res->json('data.cards'))->firstWhere('key', 'ready_to_publish')['url'])->toBe(route('m1.groups.index'));
    });

    it('koordinator tanpa periode aktif: kartu ajakan mengaktifkan periode', function () {
        DB::table('academic_periods')->where('id', $this->period)->update(['status' => 'inactive']);

        dashboardAs($this, $this->koor)
            ->assertJsonPath('data.period.status_label', 'Belum ada periode aktif')
            ->assertJsonPath('data.cards.0.key', 'no_active_period')
            ->assertJsonPath('data.timeline', []);
    });

    it('BAAF: ringkasan lintas prodi, akun nonaktif, ruangan aktif; tanpa periode/timeline prodi', function () {
        $this->d3->forceFill(['is_active' => false])->save();
        DB::table('rooms')->insert(['name' => 'GD 511 Uji', 'location' => 'Gedung 5', 'capacity' => 40, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);

        $res = dashboardAs($this, $this->baaf)->assertJsonPath('data.period', null)->assertJsonPath('data.timeline', []);
        $if = collect($res->json('data.programs'))->firstWhere('id', $this->if);
        expect($if)->toMatchArray(['active_period' => '2026/2027 Ganjil', 'group_count' => 1])
            ->and(collect($res->json('data.programs'))->firstWhere('id', $this->te)['active_period'])->toBeNull()
            ->and(cardsOf($res)['inactive_accounts'])->toBe(DB::table('users')->where('is_active', false)->count())
            ->and(cardsOf($res)['active_rooms'])->toBe(DB::table('rooms')->where('is_active', true)->count());
    });
});

describe('bagian bersama', function () {
    it('timeline: kegiatan berlangsung dan akan datang dulu (maks. 4), yang sudah lewat disembunyikan', function () {
        $act = fn (string $name, int $week, int $openDays, int $closeDays) => DB::table('timeline_activities')->insert([
            'academic_period_id' => $this->period, 'stage_id' => null, 'activity_type' => 'ta_activity', 'name' => $name,
            'week_number' => $week, 'normal_open_at' => now()->addDays($openDays), 'normal_close_at' => now()->addDays($closeDays),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $act('Pendaftaran', 1, -50, -40);
        $act('Pengajuan judul', 9, -2, 5);
        $act('Penetapan pembimbing', 10, 6, 10);
        $act('Bimbingan 1', 11, 11, 20);
        $act('Bimbingan 2', 13, 21, 30);
        $act('Seminar proposal', 16, 40, 45);

        $timeline = dashboardAs($this, $this->mhs[0])->json('data.timeline');

        expect(array_column($timeline, 'name'))->toBe(['Pengajuan judul', 'Penetapan pembimbing', 'Bimbingan 1', 'Bimbingan 2'])
            ->and(array_column($timeline, 'status'))->toBe(['ongoing', 'upcoming', 'upcoming', 'upcoming']);
    });

    it('pengumuman dari AnnouncementFeed (kosong bila belum ada); pengingat kata sandi', function () {
        dashboardAs($this, $this->d1)
            ->assertJsonPath('data.announcements', [])
            ->assertJsonPath('data.announcements_available', true)
            ->assertJsonPath('data.password_reminder', false);
    });
});

describe('halaman web', function () {
    it('Beranda tampil per peran dengan data asli', function () {
        publishedGroup($this);

        $this->actingAs($this->mhs[0])->get('/dashboard')->assertOk()
            ->assertSee('Kelompok TA Saya · TAIF-1')->assertSee('Sistem Deteksi Penyakit Daun Kopi')
            ->assertSee('Tahap C · Pembimbing aktif')->assertDontSee('Timeline Periode Aktif')
            // 12 Des 2026: lencana "Tahap berjalan" dan bagian Pengumuman dihapus dari Beranda mahasiswa.
            ->assertDontSee('Tahap berjalan')->assertSee('Pengumuman dari Koordinator TA, BAAF, dan fakultas akan muncul di sini.')
            // DEF-M05-002: kartu Seminar & Sidang memuat jadwal dan label hasil tiap tahap.
            ->assertSee('Jadwal: belum dijadwalkan')->assertSee('Hasil: belum ada');
        // HTML v6 M01: belum berkelompok → kartu status pendaftaran + Seminar & Sidang terkunci.
        $this->actingAs($this->mhs[3])->get('/dashboard')->assertOk()->assertSee('Tersedia setelah status Layak dan dipetakan ke kelompok')->assertDontSee('Kelompok TA Saya ·');
        // Beranda Dosen (9 Des 2026): pita ringkasan + kartu kelompok berisi minggu, anggota, dan bimbingan terakhir.
        $this->actingAs($this->d1)->get('/dashboard')->assertOk()->assertSee('Kelompok bimbingan')->assertSee('MoM menunggu persetujuan')
            ->assertSee('Kelompok Anda')->assertSee('Bimbingan terakhir')->assertSee('Buka ruang')->assertDontSee('Tahap berjalan');
        $this->actingAs($this->koor)->get('/dashboard')->assertOk()->assertSee('Perlu tindakan Anda')->assertSee('Verifikasi kelayakan pendaftaran')->assertSee('Buka Verifikasi');
        $this->actingAs($this->baaf)->get('/dashboard')->assertOk()->assertSee('Beranda · BAAF')->assertSee('Biro Administrasi Akademik FITE')->assertSee('Pendaftaran masuk (FITE)')
            ->assertSee('Program studi')->assertSee('Seminar, Sidang &amp; Kelulusan · perlu tindakan', false)->assertDontSee('Ringkasan prodi');
    });

    it('/beranda dan / diarahkan ke /dashboard', function () {
        $this->actingAs($this->koor)->get('/beranda')->assertRedirect('/dashboard');
        $this->actingAs($this->koor)->get('/')->assertRedirect('/dashboard');
    });
});

it('tamu: /dashboard ke /login, API 401', function () {
    $this->app['auth']->forgetGuards();

    $this->get('/dashboard')->assertRedirect('/login');
    $this->getJson('/api/v1/dashboard')->assertUnauthorized();
});
