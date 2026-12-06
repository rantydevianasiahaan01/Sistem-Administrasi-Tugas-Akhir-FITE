<?php

declare(strict_types=1);

// Grouping S5 — FR-M03-12 (Anak bimbingan), FR-M03-13 (Anak penguji, baca saja) dan kontrak publik
// untuk Modul 2: ExaminerCandidateProvider + ExaminerAssignmentService (BR-33, R12–R13).
// Acuan: Route API v3 §7.3, §11 (alur penguji); Spesifikasi Kontrak §3.3.

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Examiners\ExaminerAssignmentService;
use App\Contracts\Modul1\Examiners\ExaminerCandidateProvider;
use App\Contracts\Modul1\Examiners\ExaminerConflictException;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Models\AccountType;
use App\Modules\Modul1\Features\Grouping\Services\DatabaseExaminerAssignmentService;
use App\Modules\Modul1\Features\Grouping\Services\DatabaseExaminerCandidateProvider;
use App\Shared\Navigation\Menu;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Tests\Features\Modul1\Support\Seed;
use Tests\TestCase;

// PostgreSQL asli (skema dari schema/); RefreshDatabase diblokir, jadi pakai DatabaseTransactions.
uses(TestCase::class, DatabaseTransactions::class);

/** Kelompok TAIF-n dengan anggota + P1 (+P2), opsional dipublikasikan. */
function examGroup($test, string $name, array $students, int $p1, ?int $p2 = null, bool $published = true): int
{
    $g = Seed::group($test->if, $test->period, $test->koor->id, ['version' => 1], $name);
    foreach ($students as $s) {
        DB::table('group_members')->insert([
            'ta_group_id' => $g, 'student_id' => $s->id, 'is_active' => true, 'joined_at' => now(),
            'ta_registration_id' => Seed::registration($s->id, $test->period, [], 'eligible'),
        ]);
    }
    foreach (array_filter(['supervisor_1' => $p1, 'supervisor_2' => $p2]) as $role => $id) {
        DB::table('group_lecturers')->insert([
            'ta_group_id' => $g, 'lecturer_id' => $id, 'role' => $role, 'assigned_by' => $test->koor->id,
            'assigned_at' => now(), 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
    DB::table('ta_groups')->where('id', $g)->update(['current_title' => "Judul $name", 'is_published' => $published, 'published_at' => $published ? now() : null, 'room_stage' => $published ? 'c' : 'b']);

    return $g;
}

beforeEach(function () {
    Seed::bindRealReaders();
    $this->if = Seed::program('IF');
    $this->te = Seed::program('TE');
    $this->period = Seed::period($this->if);

    $this->koor = Seed::user(AccountType::Coordinator, $this->if);
    $this->koorTe = Seed::user(AccountType::Coordinator, $this->te);
    $this->baaf = Seed::user(AccountType::Baaf);
    $this->d = [];
    foreach (['Andi', 'Budi', 'Citra', 'Dewi'] as $n) {
        $u = Seed::user(AccountType::Lecturer, $this->if);
        DB::table('users')->where('id', $u->id)->update(['name' => "Dr. $n"]);
        $this->d[$n] = $u->refresh();
    }
    $this->dosenTe = Seed::user(AccountType::Lecturer, $this->te);
    $this->dosenNonaktif = Seed::user(AccountType::Lecturer, $this->if);
    DB::table('users')->where('id', $this->dosenNonaktif->id)->update(['is_active' => false]);
    $this->mhs = [Seed::user(AccountType::Student, $this->if), Seed::user(AccountType::Student, $this->if), Seed::user(AccountType::Student, $this->if)];

    $this->g1 = examGroup($this, 'TAIF-1', [$this->mhs[0], $this->mhs[1]], $this->d['Andi']->id, $this->d['Budi']->id);
    $this->g2 = examGroup($this, 'TAIF-2', [$this->mhs[2]], $this->d['Andi']->id, null, false); // belum dipublikasikan

    $this->candidates = app(ExaminerCandidateProvider::class);
    $this->examiners = app(ExaminerAssignmentService::class);
});

describe('kontrak penguji (untuk Modul 2)', function () {
    it('memakai implementasi asli, bukan Fake', function () {
        expect($this->candidates)->toBeInstanceOf(DatabaseExaminerCandidateProvider::class)
            ->and($this->examiners)->toBeInstanceOf(DatabaseExaminerAssignmentService::class);
    });

    it('calon penguji: dosen aktif prodi kelompok tanpa pembimbingnya, urut nama, dengan beban uji', function () {
        $list = $this->candidates->candidatesFor($this->g1);

        expect(array_map(fn ($c) => $c->name, $list))->toBe(['Dr. Citra', 'Dr. Dewi'])
            ->and($list[0]->activeExaminingCount)->toBe(0);

        $this->examiners->assign($this->g1, $this->d['Citra']->id, $this->d['Dewi']->id, $this->koor->id);
        $g3 = examGroup($this, 'TAIF-3', [], $this->d['Budi']->id);
        $list = $this->candidates->candidatesFor($g3);
        expect(array_map(fn ($c) => [$c->name, $c->activeExaminingCount], $list))
            ->toBe([['Dr. Andi', 0], ['Dr. Citra', 1], ['Dr. Dewi', 1]]);

        expect(fn () => $this->candidates->candidatesFor(999999))->toThrow(ResourceNotFoundException::class);
    });

    it('tetapkan penguji: tersimpan di group_lecturers, terbaca GroupAccessGate, notifikasi ke penguji', function () {
        $a = $this->examiners->assign($this->g1, $this->d['Citra']->id, $this->d['Dewi']->id, $this->koor->id);

        expect($a->examiner1Id)->toBe($this->d['Citra']->id)->and($a->examiner2Id)->toBe($this->d['Dewi']->id)
            ->and($a->assignedBy)->toBe($this->koor->id)
            ->and($this->examiners->current($this->g1)?->examiner2Id)->toBe($this->d['Dewi']->id)
            ->and(app(GroupAccessGate::class)->rolesIn($this->g1, $this->d['Citra']->id))->toBe([GroupRole::Examiner1])
            ->and(app(GroupAccessGate::class)->isExaminer($this->g1, $this->d['Dewi']->id))->toBeTrue()
            ->and(DB::table('notifications')->where('notifiable_id', $this->d['Citra']->id)->value('type'))->toBe('m1.examiner_assigned');
        expect($this->examiners->current($this->g2))->toBeNull();
    });

    it('ganti penguji: penugasan lama dinonaktifkan (bukan dihapus); pasangan sama tidak menambah baris', function () {
        $this->examiners->assign($this->g1, $this->d['Citra']->id, $this->d['Dewi']->id, $this->koor->id);
        $this->examiners->assign($this->g1, $this->d['Citra']->id, $this->d['Dewi']->id, $this->koor->id);
        expect(DB::table('group_lecturers')->where('ta_group_id', $this->g1)->whereIn('role', ['examiner_1', 'examiner_2'])->count())->toBe(2);

        $this->examiners->assign($this->g1, $this->d['Dewi']->id, $this->d['Citra']->id, $this->koor->id); // tukar peran
        $rows = DB::table('group_lecturers')->where('ta_group_id', $this->g1)->whereIn('role', ['examiner_1', 'examiner_2']);
        expect((clone $rows)->count())->toBe(4)
            ->and((clone $rows)->where('is_active', false)->whereNotNull('revoked_at')->count())->toBe(2)
            ->and($this->examiners->current($this->g1)?->examiner1Id)->toBe($this->d['Dewi']->id);
    });

    it('BR-33: pembimbing kelompok tidak boleh menjadi penguji (409)', function () {
        try {
            $this->examiners->assign($this->g1, $this->d['Andi']->id, $this->d['Citra']->id, $this->koor->id);
            $this->fail('Seharusnya ExaminerConflictException');
        } catch (ExaminerConflictException $e) {
            expect($e->httpStatus())->toBe(409)->and($e->reasons[0]->code)->toBe('examiner_is_supervisor');
        }
        expect($this->examiners->current($this->g1))->toBeNull();
    });

    it('validasi: penguji sama, bukan dosen aktif prodi (422); aktor bukan Koordinator prodi (403); kelompok tidak ada (404); belum dipublikasikan (409)', function () {
        expect(fn () => $this->examiners->assign($this->g1, $this->d['Citra']->id, $this->d['Citra']->id, $this->koor->id))
            ->toThrow(ValidationException::class)
            ->and(fn () => $this->examiners->assign($this->g1, $this->d['Citra']->id, $this->dosenTe->id, $this->koor->id))
            ->toThrow(ValidationException::class)
            ->and(fn () => $this->examiners->assign($this->g1, $this->d['Citra']->id, $this->dosenNonaktif->id, $this->koor->id))
            ->toThrow(ValidationException::class)
            ->and(fn () => $this->examiners->assign($this->g1, $this->d['Citra']->id, $this->mhs[0]->id, $this->koor->id))
            ->toThrow(ValidationException::class);

        foreach ([$this->koorTe, $this->baaf, $this->d['Citra']] as $actor) {
            expect(fn () => $this->examiners->assign($this->g1, $this->d['Citra']->id, $this->d['Dewi']->id, $actor->id))
                ->toThrow(NotAuthorizedException::class);
        }
        expect(fn () => $this->examiners->assign(999999, $this->d['Citra']->id, $this->d['Dewi']->id, $this->koor->id))
            ->toThrow(ResourceNotFoundException::class);

        try {
            $this->examiners->assign($this->g2, $this->d['Citra']->id, $this->d['Dewi']->id, $this->koor->id);
            $this->fail('Seharusnya RuleViolationException');
        } catch (RuleViolationException $e) {
            expect($e->reasons[0]->code)->toBe('supervisors_not_published');
        }
    });
});

describe('Anak bimbingan (FR-M03-12)', function () {
    it('hanya kelompok yang dipublikasikan tempat dosen menjadi Pembimbing 1/2', function () {
        Sanctum::actingAs($this->d['Andi'], ['modul1:*']);
        $this->getJson('/api/v1/lecturer/supervised-groups')->assertOk()
            ->assertJsonCount(1, 'data') // TAIF-2 belum dipublikasikan
            ->assertJsonPath('data.0.name', 'TAIF-1')
            ->assertJsonPath('data.0.current_title', 'Judul TAIF-1')
            ->assertJsonPath('data.0.my_role_labels', ['Pembimbing 1'])
            ->assertJsonCount(2, 'data.0.members')
            ->assertJsonPath('data.0.lecturers.1.role_label', 'Pembimbing 2')
            ->assertJsonPath('data.0.status', 'Bimbingan berjalan')
            ->assertJsonPath('data.0.workspace_url', route('m1.groups.workspace', $this->g1));

        Sanctum::actingAs($this->d['Budi'], ['modul1:*']);
        $this->getJson('/api/v1/lecturer/supervised-groups')->assertJsonPath('data.0.my_roles', ['supervisor_2']);
        Sanctum::actingAs($this->d['Citra'], ['modul1:*']);
        $this->getJson('/api/v1/lecturer/supervised-groups')->assertOk()->assertJsonCount(0, 'data');
    });

    it('hanya akun Dosen; 401 tanpa login', function () {
        $this->getJson('/api/v1/lecturer/supervised-groups')->assertUnauthorized();
        foreach ([$this->koor, $this->baaf, $this->mhs[0]] as $u) {
            Sanctum::actingAs($u, ['modul1:*']);
            $this->getJson('/api/v1/lecturer/supervised-groups')->assertForbidden();
        }
    });

    it('halaman /anak-bimbingan', function () {
        $this->actingAs($this->d['Andi'])->get('/anak-bimbingan')->assertOk()
            ->assertSee('Anak Bimbingan')->assertSee('TAIF-1')->assertSee('Pembimbing 1')->assertDontSee('TAIF-2');
        $this->actingAs($this->d['Citra'])->get('/anak-bimbingan')->assertOk()->assertSee('Belum ada kelompok bimbingan');
        $this->actingAs($this->mhs[0])->get('/anak-bimbingan')->assertForbidden();
    });
});

describe('Anak penguji (FR-M03-13, baca saja)', function () {
    it('tanpa penugasan: data kosong + pesan (AC5); setelah penugasan muncul', function () {
        Sanctum::actingAs($this->d['Citra'], ['modul1:*']);
        $this->getJson('/api/v1/lecturer/examined-groups')->assertOk()
            ->assertJsonPath('data', [])->assertJsonPath('message', 'Belum ada kelompok yang diuji.');

        $this->examiners->assign($this->g1, $this->d['Citra']->id, $this->d['Dewi']->id, $this->koor->id);
        $this->getJson('/api/v1/lecturer/examined-groups')->assertOk()
            ->assertJsonPath('data.0.name', 'TAIF-1')->assertJsonPath('data.0.my_role_labels', ['Penguji 1'])
            ->assertJsonMissingPath('message');
    });

    it('baca saja: metode tulis ke /lecturer/examined-groups = 405 (AC6)', function () {
        Sanctum::actingAs($this->d['Citra'], ['modul1:*']);
        $this->postJson('/api/v1/lecturer/examined-groups')->assertStatus(405);
        $this->deleteJson('/api/v1/lecturer/examined-groups')->assertStatus(405);
    });

    it('menu Anak penguji hanya tampil bila ada penugasan aktif (sidebar dan GET /me)', function () {
        $this->actingAs($this->d['Citra']);
        expect(Menu::for('dosen')->flatMap(fn ($i) => [$i['route'] ?? null, ...collect($i['children'] ?? [])->pluck('route')]))->not->toContain('m1.lecturer.examined')->toContain('m1.lecturer.supervised');
        $this->get('/anak-penguji')->assertOk()->assertSee('Belum ada kelompok yang diuji');

        $this->examiners->assign($this->g1, $this->d['Citra']->id, $this->d['Dewi']->id, $this->koor->id);
        expect(Menu::for('dosen')->flatMap(fn ($i) => [$i['route'] ?? null, ...collect($i['children'] ?? [])->pluck('route')]))->toContain('m1.lecturer.examined');
        $this->get('/anak-penguji')->assertOk()->assertSee('TAIF-1')->assertSee('Penguji 1');

        Sanctum::actingAs($this->d['Citra'], ['modul1:*']);
        expect(collect($this->getJson('/api/v1/me')->json('data.menus'))->pluck('route'))->toContain('m1.lecturer.examined');
    });

    it('Beranda Dosen: kartu kelompok uji bertautan ke /anak-penguji', function () {
        $this->examiners->assign($this->g1, $this->d['Citra']->id, $this->d['Dewi']->id, $this->koor->id);
        Sanctum::actingAs($this->d['Citra'], ['modul1:*']);

        $card = collect($this->getJson('/api/v1/dashboard')->json('data.cards'))->firstWhere('key', 'examined_groups');
        expect($card['count'])->toBe(1)->and($card['url'])->toBe(route('m1.lecturer.examined'));
    });
});
