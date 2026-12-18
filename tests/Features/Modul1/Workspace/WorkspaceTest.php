<?php

declare(strict_types=1);

// Workspace — FR-M03-11 tahap a–b (S4): ruang kelompok terbuka bertahap, fitur terbuka/terkunci
// dengan alasan, isi untuk penguji dibatasi (AC5), GET /me/group, halaman /kelompok/{group}.
// Acuan: Route API v3 §4.1, §7.1, halaman web M03.

use App\Contracts\Modul2\Assessment\AssessmentPhase;
use App\Contracts\Modul2\Assessment\AssessmentStatusProvider;
use App\Contracts\Modul2\Assessment\StageAssessmentStatus;
use App\Models\AccountType;
use App\Modules\Modul1\Features\Documents\Livewire\GroupDocuments;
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
    $this->sempro = Seed::stage($this->if, $this->period, 'Seminar Proposal', 1, 'ta_1');

    $this->koor = Seed::user(AccountType::Coordinator, $this->if);
    $this->koorTe = Seed::user(AccountType::Coordinator, $this->te);
    $this->baaf = Seed::user(AccountType::Baaf);
    $this->d1 = Seed::user(AccountType::Lecturer, $this->if);
    $this->d2 = Seed::user(AccountType::Lecturer, $this->if);
    $this->d3 = Seed::user(AccountType::Lecturer, $this->if);

    $this->mhs = collect(range(1, 3))->map(function () {
        $s = Seed::user(AccountType::Student, $this->if);
        Seed::registration($s->id, $this->period, [], 'eligible');

        return $s;
    })->all();

    Sanctum::actingAs($this->koor, ['modul1:*']);
    $this->group = (int) $this->postJson('/api/v1/groups', ['name' => 'TAIF-1', 'member_ids' => [$this->mhs[0]->id, $this->mhs[1]->id]])
        ->assertCreated()->json('data.id');
    $this->postJson("/api/v1/groups/{$this->group}/publish")->assertOk();
});

function workspaceAs($test, $user)
{
    Sanctum::actingAs($user, ['modul1:*']);

    return $test->getJson("/api/v1/groups/{$test->group}/workspace");
}

/** Ajukan → ambil (D1) → setujui (P2 = D2). Kelompok naik ke tahap b. */
function approveTitle($test): int
{
    Sanctum::actingAs($test->mhs[0], ['modul1:*']);
    $id = (int) $test->postJson("/api/v1/groups/{$test->group}/title-proposals", [
        'title' => 'Sistem Deteksi Penyakit Daun Kopi',
        'description' => 'Klasifikasi citra daun kopi memakai CNN untuk petani.',
        'field' => 'Kecerdasan Buatan', 'proposal' => proposalPdf(),
    ])->assertCreated()->json('data.id');
    Sanctum::actingAs($test->d1, ['modul1:*']);
    $test->postJson("/api/v1/title-proposals/$id/claim")->assertOk();
    Sanctum::actingAs($test->koor, ['modul1:*']);
    $test->postJson("/api/v1/title-proposals/$id/approve-supervisor", ['secondary_supervisor_id' => $test->d2->id])->assertOk();

    return $id;
}

function publishGroup($test): void
{
    Sanctum::actingAs($test->koor, ['modul1:*']);
    $test->postJson("/api/v1/groups/{$test->group}/supervisors/publish")->assertOk();
}

/** @return array<string, array<string, mixed>> fitur dikunci key */
function featuresOf($response): array
{
    return collect($response->json('data.features'))->keyBy('key')->all();
}

describe('tahap ruang kelompok (AC1–AC2)', function () {
    it('tahap a: judul terbuka, fitur bimbingan terkunci karena judul belum disetujui', function () {
        $res = workspaceAs($this, $this->mhs[0])->assertOk()
            ->assertJsonPath('data.group.name', 'TAIF-1')
            ->assertJsonPath('data.group.official_code', 'TAIF-2026/2027-01')
            ->assertJsonPath('data.room_stage.code', 'a')
            ->assertJsonPath('data.room_stage.steps.0.current', true)
            ->assertJsonPath('data.viewer.roles', ['member'])
            ->assertJsonPath('data.title_proposal', null)
            ->assertJsonCount(2, 'data.members')
            ->assertJsonPath('data.lecturers', []);

        $f = featuresOf($res);
        expect($f['title']['open'])->toBeTrue()
            ->and($f['title']['url'])->toBe(route('m1.groups.title', ['group' => $this->group]))
            ->and($f['guidance_schedules']['open'])->toBeFalse()
            ->and($f['guidance_schedules']['locked_reason']['code'])->toBe('title_not_approved')
            ->and($f['documents']['opens_at_stage'])->toBe('c');

        // Kemajuan penilaian: NullAssessmentStatusProvider → semua tahap belum dimulai
        expect($res->json('data.assessments'))->toBe([[
            'stage_id' => $this->sempro, 'name' => 'Seminar Proposal', 'order' => 1,
            'phase' => 'not_started', 'scheduled_at' => null, 'result_label' => null,
        ]]);
    });

    it('usulan judul tampil bagi anggota dan Koordinator (status dan dosen pengambil)', function () {
        Sanctum::actingAs($this->mhs[0], ['modul1:*']);
        $id = (int) $this->postJson("/api/v1/groups/{$this->group}/title-proposals", [
            'title' => 'Aplikasi Presensi Berbasis QR Code', 'description' => 'Presensi kuliah memakai kode QR dinamis.', 'field' => 'Rekayasa Perangkat Lunak', 'proposal' => proposalPdf(),
        ])->assertCreated()->json('data.id');
        Sanctum::actingAs($this->d1, ['modul1:*']);
        $this->postJson("/api/v1/title-proposals/$id/claim")->assertOk();

        workspaceAs($this, $this->koor)->assertOk()
            ->assertJsonPath('data.title_proposal.status', 'selected')
            ->assertJsonPath('data.title_proposal.selected_by', $this->d1->name)
            ->assertJsonPath('data.room_stage.code', 'a');
    });

    it('tahap b: judul disetujui, fitur bimbingan menunggu publikasi pembimbing', function () {
        approveTitle($this);

        $res = workspaceAs($this, $this->mhs[1])->assertOk()
            ->assertJsonPath('data.room_stage.code', 'b')
            ->assertJsonPath('data.group.current_title', 'Sistem Deteksi Penyakit Daun Kopi')
            ->assertJsonPath('data.title_proposal.status', 'approved')
            ->assertJsonPath('data.lecturers', []); // belum dipublikasikan

        expect(featuresOf($res)['meeting_minutes']['locked_reason']['code'])->toBe('supervisors_not_published');
    });

    it('tahap c: pembimbing tampil; fitur bimbingan, dokumen, dan kesiapan terbuka (route Guidance/Documents/Readiness terdaftar)', function () {
        approveTitle($this);
        publishGroup($this);

        $res = workspaceAs($this, $this->mhs[0])->assertOk()
            ->assertJsonPath('data.room_stage.code', 'c')
            ->assertJsonPath('data.room_stage.steps.2.current', true)
            ->assertJsonPath('data.lecturers.0.role_label', 'Pembimbing 1')
            ->assertJsonPath('data.lecturers.1.name', $this->d2->name);

        $f = featuresOf($res);
        foreach (['guidance_schedules' => 'jadwal', 'meeting_minutes' => 'mom', 'documents' => 'dokumen', 'similarity' => 'similarity', 'readiness' => 'kesiapan'] as $key => $path) {
            expect($f[$key]['open'])->toBeTrue()
                ->and($f[$key]['url'])->toEndWith("/kelompok/{$this->group}/$path")
                ->and($f[$key]['locked_reason'])->toBeNull();
        }
    });
});

describe('akses dan isi per peran (AC4–AC5)', function () {
    it('mahasiswa lain, Koordinator prodi lain, BAAF, dosen yang belum dipublikasikan → 403; kelompok tidak ada → 404', function () {
        approveTitle($this);

        foreach ([$this->mhs[2], $this->koorTe, $this->baaf, $this->d1] as $user) {
            workspaceAs($this, $user)->assertForbidden();
        }
        Sanctum::actingAs($this->koor, ['modul1:*']);
        $this->getJson('/api/v1/groups/999999/workspace')->assertNotFound();

        publishGroup($this);
        workspaceAs($this, $this->d1)->assertOk()->assertJsonPath('data.viewer.roles', ['primary_supervisor']);
    });

    it('pembimbing melihat fitur bimbingan tetapi tidak melihat usulan judul (bukan anggota/Koordinator)', function () {
        approveTitle($this);
        publishGroup($this);

        $res = workspaceAs($this, $this->d2)->assertOk()->assertJsonPath('data.title_proposal', null);
        $f = featuresOf($res);
        expect($f)->toHaveKeys(['title', 'meeting_minutes', 'documents'])
            ->and($f['title']['url'])->toBeNull(); // halaman judul hanya untuk anggota dan Koordinator
    });

    it('penguji tanpa peran lain hanya melihat judul, dokumen, dan jadwal sidang (AC5)', function () {
        approveTitle($this);
        publishGroup($this);
        DB::table('group_lecturers')->insert([
            'ta_group_id' => $this->group, 'lecturer_id' => $this->d3->id, 'role' => 'examiner_1', 'assigned_by' => $this->koor->id,
            'assigned_at' => now(), 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $res = workspaceAs($this, $this->d3)->assertOk()
            ->assertJsonPath('data.viewer.limited', true)
            ->assertJsonPath('data.title_proposal', null);
        expect(array_keys(featuresOf($res)))->toBe(['title', 'documents', 'assessment_schedule']);
    });
});

describe('GET /me/group dan halaman web', function () {
    it('/me/group: kelompok mahasiswa, null bila belum berkelompok, dosen 403', function () {
        Sanctum::actingAs($this->mhs[0], ['modul1:*']);
        $this->getJson('/api/v1/me/group')->assertOk()->assertJsonPath('data.group.id', $this->group);

        Sanctum::actingAs($this->mhs[2], ['modul1:*']);
        $this->getJson('/api/v1/me/group')->assertOk()->assertJsonPath('data', null);

        Sanctum::actingAs($this->d1, ['modul1:*']);
        $this->getJson('/api/v1/me/group')->assertForbidden();
    });

    it('/kelompok/{group}: anggota dan Koordinator boleh, lainnya 403', function () {
        approveTitle($this);

        $this->actingAs($this->mhs[0])->get("/kelompok/{$this->group}")->assertOk()
            ->assertSee('Kelompok TA · TAIF-1')->assertSee('Sistem Deteksi Penyakit Daun Kopi')
            ->assertSee('Terbuka setelah pembimbing dipublikasikan Koordinator.');
        $this->actingAs($this->koor)->get("/kelompok/{$this->group}")->assertOk();
        $this->actingAs($this->mhs[2])->get("/kelompok/{$this->group}")->assertForbidden();
        $this->actingAs($this->baaf)->get("/kelompok/{$this->group}")->assertForbidden();
    });

    it('ruang kelompok memakai tab HTML v6; sebelum pembimbing terbit tab tahap c terkunci dan Ringkasan menampilkan tahap ruang (11 Des 2026)', function () {
        // DEF-M03-003: Tahap A menampilkan teks panduan dan alasan kunci sesuai WorkspaceBuilder.
        $this->actingAs($this->mhs[0])->get("/kelompok/{$this->group}")->assertOk()
            ->assertSee('Ajukan usulan judul. Fitur bimbingan terbuka setelah judul disetujui dan pembimbing dipublikasikan.')
            ->assertSee('Terbuka setelah usulan judul disetujui Koordinator dan pembimbing dipublikasikan.');

        approveTitle($this);
        $this->actingAs($this->mhs[0])->get("/kelompok/{$this->group}")->assertOk()
            ->assertSee('Judul sudah disetujui. Menunggu Koordinator memublikasikan pembimbing.')
            ->assertSee('Terbuka setelah pembimbing dipublikasikan Koordinator.')
            ->assertDontSee('Terbuka setelah usulan judul disetujui Koordinator');

        $html = $this->actingAs($this->mhs[0])->get("/kelompok/{$this->group}")->assertOk()->getContent();
        expect($html)->toContain('Ringkasan')->toContain('Usulan Judul')->toContain('Bimbingan &amp; MoM')
            ->toContain('Dokumen')->toContain('Pengajuan Perubahan')
            ->toContain('aria-disabled="true"')
            ->toContain('Tahap B · Judul disetujui')
            ->toContain('Anggota (');
    });

    it('tab Pengajuan Perubahan (/kelompok/{group}/perubahan): anggota dan Koordinator boleh, lainnya 403', function () {
        $this->actingAs($this->mhs[0])->get("/kelompok/{$this->group}/perubahan")->assertOk()
            ->assertSee('Pengajuan Perubahan')->assertSee('Belum ada pengajuan perubahan');
        $this->actingAs($this->koor)->get("/kelompok/{$this->group}/perubahan")->assertOk();
        $this->actingAs($this->mhs[2])->get("/kelompok/{$this->group}/perubahan")->assertForbidden();
        $this->actingAs($this->baaf)->get("/kelompok/{$this->group}/perubahan")->assertForbidden();
    });

    it('/kelompok-saya: mahasiswa diarahkan ke ruangnya; belum berkelompok tampil keadaan kosong; dosen 403', function () {
        $this->actingAs($this->mhs[1])->get('/kelompok-saya')->assertRedirect(route('m1.groups.workspace', ['group' => $this->group]));
        $this->actingAs($this->mhs[2])->get('/kelompok-saya')->assertOk()->assertSee('Anda belum punya kelompok');
        $this->actingAs($this->d1)->get('/kelompok-saya')->assertForbidden();
    });

    it('menu "Kelompok Saya" mahasiswa kini tersedia di /me', function () {
        Sanctum::actingAs($this->mhs[0], ['modul1:*']);
        $menu = collect($this->getJson('/api/v1/me')->assertOk()->json('data.menus'))->firstWhere('route', 'm1.kelompok.index');

        expect($menu['available'])->toBeTrue();
    });
});

it('mahasiswa (HTML v6): submenu Kelompok TA di sidebar, judul memuat tab aktif, Kesiapan maju menampilkan 4 kegiatan (12 Des 2026)', function () {
    approveTitle($this);
    $html = $this->actingAs($this->mhs[0])->get("/kelompok/{$this->group}")->assertOk()->getContent();
    // Sebelum pembimbing dipublikasikan: Ringkasan & Usulan Judul terbuka, tab tahap c tergembok di submenu.
    expect($html)->toContain('href="'.route('m1.groups.title', ['group' => $this->group]).'"')
        ->not->toContain('href="'.route('m1.groups.sessions', ['group' => $this->group]).'"')
        ->not->toContain('href="'.route('m1.groups.weekly-reports', ['group' => $this->group]).'"');

    publishGroup($this);
    $html = $this->actingAs($this->mhs[0])->get("/kelompok/{$this->group}")->assertOk()->getContent();
    expect($html)->toContain('href="'.route('m1.groups.sessions', ['group' => $this->group]).'"')
        ->toContain('href="'.route('m1.groups.weekly-reports', ['group' => $this->group]).'"')->toContain('LA Mingguan')
        ->toContain(' · Ringkasan</span>')
        ->toContain('Kesiapan maju')
        ->toContain('Seminar Proposal · aktif')->toMatch('/title="\d+ dari \d+ syarat terpenuhi"/')->toContain('Sidang TA-I')->toContain('Seminar Hasil')->toContain('Sidang TA-II')
        ->toContain('Sidang TA-I terbuka setelah Seminar Proposal dinyatakan lulus');

    // API /me tetap memuat satu tujuan "Kelompok TA" (rute m1.kelompok.index), bukan tab per kelompok.
    Sanctum::actingAs($this->mhs[0], ['modul1:*']);
    $routes = collect($this->getJson('/api/v1/me')->assertOk()->json('data.menus'))->pluck('route');
    expect($routes)->toContain('m1.kelompok.index')->not->toContain('m1.groups.workspace');
});

it('Kesiapan maju: Sidang TA-I baru terbuka setelah Seminar Proposal selesai di Modul 2, bukan sekadar siap maju', function () {
    // Snapshot konfigurasi diambil saat kelompok dibentuk: tambahkan Sidang TA-I dulu, lalu bentuk kelompok baru (mhs[2]).
    Seed::stage($this->if, $this->period, 'Sidang TA-I', 2, 'ta_1');
    Sanctum::actingAs($this->koor, ['modul1:*']);
    $this->group = (int) $this->postJson('/api/v1/groups', ['name' => 'TAIF-2', 'member_ids' => [$this->mhs[2]->id]])->assertCreated()->json('data.id');
    $this->postJson("/api/v1/groups/{$this->group}/publish")->assertOk();
    $this->mhs[0] = $this->mhs[2]; // approveTitle() mengajukan judul atas nama mhs[0]
    approveTitle($this);
    publishGroup($this);

    // Modul 2 belum melaporkan apa pun (fallback kosong): Seminar Proposal tetap aktif, Sidang TA-I tergembok.
    $html = $this->actingAs($this->mhs[0])->get("/kelompok/{$this->group}")->assertOk()->getContent();
    expect($html)->toContain('Seminar Proposal · aktif')->toContain('Sidang TA-I terbuka setelah Seminar Proposal dinyatakan lulus')
        ->not->toContain('Sidang TA-I · aktif');

    // Tab Dokumen memakai gembok yang sama; tahap tergembok tidak dapat dipilih (12 Des 2026).
    $ta1 = (int) DB::table('stages')->where('name', 'Sidang TA-I')->value('id');
    Livewire::actingAs($this->mhs[0])->test(GroupDocuments::class, ['groupId' => $this->group])
        ->assertSee('Seminar Proposal · aktif')->assertSee('Sidang TA-I terbuka setelah Seminar Proposal dinyatakan lulus')
        ->set('stageId', $ta1)->assertSet('stageId', $this->sempro);

    // Seminar Proposal selesai (lulus, revisi tuntas) → Sidang TA-I menjadi kegiatan aktif.
    $selesai = new StageAssessmentStatus($this->group, $this->sempro, AssessmentPhase::Completed, null, 'Lulus');
    app()->instance(AssessmentStatusProvider::class, new class($selesai) implements AssessmentStatusProvider
    {
        public function __construct(private $s) {}

        public function forGroup(int $groupId): array
        {
            return [$this->s];
        }

        public function forGroups(array $groupIds): array
        {
            return [$this->s->groupId => [$this->s]];
        }
    });
    $html = $this->actingAs($this->mhs[0])->get("/kelompok/{$this->group}")->assertOk()->getContent();
    expect($html)->toContain('Sidang TA-I · aktif')->toContain('Seminar Hasil terbuka setelah Sidang TA-I dinyatakan lulus');
});

it('DEF-M05-002: Ringkasan ruang kelompok menampilkan kemajuan asesmen tiap tahap (fase, jadwal, hasil)', function () {
    Seed::stage($this->if, $this->period, 'Sidang TA-I', 2, 'ta_1');
    Sanctum::actingAs($this->koor, ['modul1:*']);
    $this->group = (int) $this->postJson('/api/v1/groups', ['name' => 'TAIF-2', 'member_ids' => [$this->mhs[2]->id]])->assertCreated()->json('data.id');
    $this->postJson("/api/v1/groups/{$this->group}/publish")->assertOk();
    $this->mhs[0] = $this->mhs[2];
    approveTitle($this);
    publishGroup($this);

    // Modul 2 melaporkan Seminar Proposal terjadwal; Sidang TA-I belum dimulai.
    $jadwal = new DateTimeImmutable('2027-01-20 09:00:00', new DateTimeZone('Asia/Jakarta'));
    $status = new StageAssessmentStatus($this->group, $this->sempro, AssessmentPhase::Scheduled, $jadwal, 'Lulus dengan revisi');
    app()->instance(AssessmentStatusProvider::class, new class($status) implements AssessmentStatusProvider
    {
        public function __construct(private $s) {}

        public function forGroup(int $groupId): array
        {
            return [$this->s];
        }

        public function forGroups(array $groupIds): array
        {
            return [$this->s->groupId => [$this->s]];
        }
    });
    $html = $this->actingAs($this->mhs[0])->get("/kelompok/{$this->group}")->assertOk()->getContent();
    expect($html)->toContain('Kemajuan asesmen')
        ->toContain('Terjadwal')->toContain('20 Januari 2027, 09.00 WIB')->toContain('Hasil: Lulus dengan revisi')
        ->toContain('Belum dimulai')->toContain('belum dijadwalkan');
});
