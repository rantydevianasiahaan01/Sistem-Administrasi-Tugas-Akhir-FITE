<?php

declare(strict_types=1);

// Grading S5 — FR-M01-06 (komponen nilai berpohon, bobot = 100% per tingkat, porsi penilai, rubrik)
// dan kontrak internal GradingConfigReader untuk snapshot kelompok. Acuan: Route API v3 §5
// (`CP/stages/{stage}/assessment-components`), Spesifikasi Kontrak v1.0 §3.5 (bentuk rubrik), BR-36.

use App\Contracts\Modul1\Configuration\ConfigurationReader;
use App\Models\AccountType;
use App\Modules\Modul1\Contracts\Configuration\ConfigurationSnapshotBuilder;
use App\Modules\Modul1\Contracts\Grading\GradingConfigReader;
use App\Modules\Modul1\Features\Grading\Livewire\AssessmentComponents;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

function gradingUrl(object $t, ?int $stage = null, ?int $program = null, ?int $period = null): string
{
    return '/api/v1/config/study-programs/'.($program ?? $t->if).'/periods/'.($period ?? $t->period)
        .'/stages/'.($stage ?? $t->sempro).'/assessment-components';
}

function gradingVersion(object $t): int
{
    return (int) DB::table('program_configurations')->where('study_program_id', $t->if)
        ->where('academic_period_id', $t->period)->value('version');
}

/** Pohon S1IF (PRD Modul 2 AC-F08.4-02, AC-F10.2-01): NS 40 (A 40, B1 5, B2 5, C 50), NB 45, NAD 15. */
function s1ifTree(): array
{
    return [
        ['name' => 'Nilai Sidang (NS)', 'weight' => 40, 'responsible_role' => 'examiner_1',
            'shares' => [['assessor_role' => 'examiner_1', 'share' => 50], ['assessor_role' => 'examiner_2', 'share' => 50]],
            'children' => [
                ['name' => 'A Deliverables', 'weight' => 40, 'responsible_role' => 'examiner_1',
                    'rubric' => [['label' => 'Kelengkapan', 'description' => 'Dokumen lengkap', 'max_score' => 60], ['label' => 'Kualitas', 'max_score' => 40]]],
                ['name' => 'B1 Presentasi – Delivery', 'weight' => 5, 'responsible_role' => 'examiner_1'],
                ['name' => 'B2 Presentasi – Organization', 'weight' => 5, 'responsible_role' => 'examiner_1'],
                ['name' => 'C Tanya jawab', 'weight' => 50, 'responsible_role' => 'examiner_2'],
            ]],
        ['name' => 'Nilai Bimbingan (NB)', 'weight' => 45, 'responsible_role' => 'supervisor'],
        ['name' => 'Nilai Administrasi (NAD)', 'weight' => 15, 'responsible_role' => 'coordinator'],
    ];
}

beforeEach(function () {
    Seed::bindRealReaders();
    $this->if = Seed::program('IF');
    $this->te = Seed::program('TE');
    $this->period = Seed::period($this->if);
    $this->periodTe = Seed::period($this->te);
    Seed::profile($this->if, $this->period);
    $this->sempro = Seed::stage($this->if, $this->period, 'Seminar Proposal', 1, 'ta_1');
    $this->sidang1 = Seed::stage($this->if, $this->period, 'Sidang TA-I', 2, 'ta_1');
    $this->sidang2 = Seed::stage($this->if, $this->period, 'Sidang TA-II', 3, 'ta_2');
    $this->stageTe = Seed::stage($this->te, $this->periodTe, 'Seminar Proposal', 1, 'ta_1');

    $this->koor = Seed::user(AccountType::Coordinator, $this->if);
    $this->koorTe = Seed::user(AccountType::Coordinator, $this->te);
    $this->baaf = Seed::user(AccountType::Baaf);
    $this->dosen = Seed::user(AccountType::Lecturer, $this->if);
    $this->mhs = Seed::user(AccountType::Student, $this->if);
});

describe('simpan sekaligus (FR-M01-06 AC1)', function () {
    it('Koordinator menyimpan pohon komponen + porsi + rubrik; versi naik; GET mengembalikan pohon yang sama', function () {
        Sanctum::actingAs($this->koor, ['modul1:*']);
        $before = gradingVersion($this);

        $res = $this->putJson(gradingUrl($this), ['components' => s1ifTree()])->assertOk()
            ->assertJsonPath('data.phase', 'ta_1')
            ->assertJsonPath('data.total_weight', 100)
            ->assertJsonPath('data.can_edit', true)
            ->assertJsonCount(3, 'data.components')
            ->assertJsonCount(4, 'data.components.0.children')
            ->assertJsonPath('data.components.0.shares', [
                ['assessor_role' => 'examiner_1', 'share' => 50], ['assessor_role' => 'examiner_2', 'share' => 50],
            ])
            ->assertJsonPath('data.components.0.children.0.rubric', [
                ['label' => 'Kelengkapan', 'description' => 'Dokumen lengkap', 'max_score' => 60],
                ['label' => 'Kualitas', 'description' => null, 'max_score' => 40],
            ])
            // Daun tanpa porsi: 100% untuk penanggung jawab.
            ->assertJsonPath('data.components.1.shares', [['assessor_role' => 'supervisor', 'share' => 100]])
            ->assertJsonPath('data.components.0.children.3.shares', [['assessor_role' => 'examiner_2', 'share' => 100]])
            // Induk tanpa porsi tetap kosong (dinilai dari anaknya).
            ->assertJsonPath('data.phase_stages', [
                ['id' => $this->sempro, 'name' => 'Seminar Proposal'], ['id' => $this->sidang1, 'name' => 'Sidang TA-I'],
            ]);

        expect(DB::table('assessment_components')->where('academic_period_id', $this->period)->count())->toBe(7)
            ->and(DB::table('assessment_components')->where('name', 'A Deliverables')->value('parent_id'))
            ->toBe($res->json('data.components.0.id'))
            ->and(DB::table('component_assessor_shares')->count())->toBe(2 + 4 + 2)
            ->and(gradingVersion($this))->toBe($before + 1);

        // Tahap lain pada fase yang sama memakai pohon yang sama; fase TA-2 terpisah.
        $this->getJson(gradingUrl($this, $this->sidang1))->assertOk()->assertJsonPath('data.components', $res->json('data.components'));
        $this->getJson(gradingUrl($this, $this->sidang2))->assertOk()->assertJsonPath('data.components', [])
            ->assertJsonPath('data.total_weight', 0);
    });

    it('memperbarui berdasarkan id, menghapus yang tidak dikirim; kiriman sama tidak menaikkan versi', function () {
        Sanctum::actingAs($this->koor, ['modul1:*']);
        $tree = $this->putJson(gradingUrl($this), ['components' => s1ifTree()])->assertOk()->json('data.components');
        $v = gradingVersion($this);

        $this->putJson(gradingUrl($this), ['components' => $tree])->assertOk();
        expect(gradingVersion($this))->toBe($v);

        // NS 55 tanpa B2 (B1 10), NB 45, NAD dihapus.
        $tree[0]['weight'] = 55;
        $tree[0]['name'] = 'Nilai Sidang';
        $tree[0]['children'][1]['weight'] = 10;
        unset($tree[0]['children'][2]);
        $tree[0]['children'] = array_values($tree[0]['children']);
        unset($tree[2]);
        $nsId = $tree[0]['id'];

        $this->putJson(gradingUrl($this), ['components' => array_values($tree)])->assertOk()
            ->assertJsonPath('data.components.0.id', $nsId)
            ->assertJsonPath('data.components.0.name', 'Nilai Sidang')
            ->assertJsonCount(2, 'data.components')
            ->assertJsonCount(3, 'data.components.0.children');

        expect(DB::table('assessment_components')->where('name', 'B2 Presentasi – Organization')->exists())->toBeFalse()
            ->and(DB::table('assessment_components')->where('name', 'Nilai Administrasi (NAD)')->exists())->toBeFalse()
            ->and(gradingVersion($this))->toBe($v + 1);
    });

    it('daftar kosong menghapus semua komponen fase itu; id dari fase lain = 422', function () {
        Sanctum::actingAs($this->koor, ['modul1:*']);
        $ta2 = $this->putJson(gradingUrl($this, $this->sidang2), ['components' => [
            ['name' => 'Nilai Sidang', 'weight' => 100, 'responsible_role' => 'examiner_1'],
        ]])->assertOk()->json('data.components');

        $this->putJson(gradingUrl($this), ['components' => [
            ['id' => $ta2[0]['id'], 'name' => 'Curian', 'weight' => 100, 'responsible_role' => 'supervisor'],
        ]])->assertUnprocessable()->assertJsonValidationErrors('components.0.id');

        $this->putJson(gradingUrl($this, $this->sidang2), ['components' => []])->assertOk()->assertJsonPath('data.components', []);
        expect(DB::table('assessment_components')->where('phase', 'ta_2')->count())->toBe(0);
    });
});

describe('validasi (FR-M01-06 AC2)', function () {
    it('total bobot ≠ 100% per tingkat = 422 dengan selisih; tidak ada yang tersimpan', function () {
        Sanctum::actingAs($this->koor, ['modul1:*']);
        $tree = s1ifTree();
        $tree[2]['weight'] = 10;                     // utama 95 → kurang 5
        $tree[0]['children'][3]['weight'] = 60;      // anak NS 110 → lebih 10
        $v = gradingVersion($this);

        $res = $this->putJson(gradingUrl($this), ['components' => $tree])->assertUnprocessable()
            ->assertJsonValidationErrors(['components', 'components.0.children']);

        expect($res->json('errors.components.0'))->toBe('Total bobot komponen utama 95%, kurang 5% dari 100%.')
            ->and($res->json('errors')['components.0.children'][0])
            ->toBe('Total bobot subkomponen "Nilai Sidang (NS)" 110%, lebih 10% dari 100%.')
            ->and(collect($res->json('mismatches'))->firstWhere('path', 'components'))
            ->toMatchArray(['kind' => 'weight', 'total' => 95, 'difference' => 5])
            ->and(collect($res->json('mismatches'))->firstWhere('path', 'components.0.children'))
            ->toMatchArray(['kind' => 'weight', 'parent' => 'Nilai Sidang (NS)', 'total' => 110, 'difference' => -10])
            ->and(DB::table('assessment_components')->count())->toBe(0)
            ->and(gradingVersion($this))->toBe($v);
    });

    it('porsi penilai, rubrik, peran, nama, bobot, dan kedalaman diperiksa (422)', function () {
        Sanctum::actingAs($this->koor, ['modul1:*']);
        $tree = s1ifTree();
        $tree[0]['shares'] = [['assessor_role' => 'examiner_1', 'share' => 50], ['assessor_role' => 'examiner_2', 'share' => 40]];
        $tree[0]['children'][0]['rubric'] = [['label' => '', 'max_score' => 10], ['label' => 'X', 'max_score' => 0]];
        $tree[0]['children'][1]['name'] = 'a deliverables';     // ganda (beda huruf) di tingkat yang sama
        $tree[1]['responsible_role'] = 'kaprodi';
        $tree[1]['shares'] = [['assessor_role' => 'supervisor', 'share' => 50], ['assessor_role' => 'supervisor', 'share' => 50]];
        $tree[2]['weight'] = 'lima belas';

        $res = $this->putJson(gradingUrl($this), ['components' => $tree])->assertUnprocessable()->assertJsonValidationErrors([
            'components.0.shares', 'components.0.children.0.rubric.0.label', 'components.0.children.0.rubric.1.max_score',
            'components.0.children.1.name', 'components.1.responsible_role', 'components.1.shares.1.assessor_role',
            'components.2.weight',
        ]);
        expect($res->json('errors')['components.0.shares'][0])->toBe('Total porsi penilai "Nilai Sidang (NS)" 90%; harus 100%.');

        $deep = [['name' => 'L1', 'weight' => 100, 'responsible_role' => 'supervisor', 'children' => [
            ['name' => 'L2', 'weight' => 100, 'responsible_role' => 'supervisor', 'children' => [
                ['name' => 'L3', 'weight' => 100, 'responsible_role' => 'supervisor', 'children' => [
                    ['name' => 'L4', 'weight' => 100, 'responsible_role' => 'supervisor'],
                ]],
            ]],
        ]]];
        $this->putJson(gradingUrl($this), ['components' => $deep])->assertUnprocessable()
            ->assertJsonValidationErrors('components.0.children.0.children.0.children');

        $this->putJson(gradingUrl($this), [])->assertUnprocessable()->assertJsonValidationErrors('components');
        expect(DB::table('assessment_components')->count())->toBe(0);
    });

    it('profil konfigurasi belum ada = 409 dan tidak tersimpan', function () {
        Sanctum::actingAs($this->koorTe, ['modul1:*']);
        $this->putJson(gradingUrl($this, $this->stageTe, $this->te, $this->periodTe), ['components' => [
            ['name' => 'Nilai', 'weight' => 100, 'responsible_role' => 'supervisor'],
        ]])->assertConflict()->assertJsonPath('reasons.0.code', 'config_profile_missing');
        expect(DB::table('assessment_components')->count())->toBe(0);
    });
});

describe('akses (R3)', function () {
    it('ubah hanya Koordinator prodi; lihat Koordinator dan BAAF; tahap/periode prodi lain 404', function () {
        $body = ['components' => s1ifTree()];
        foreach ([$this->koorTe, $this->baaf, $this->dosen, $this->mhs] as $u) {
            Sanctum::actingAs($u, ['modul1:*']);
            $this->putJson(gradingUrl($this), $body)->assertForbidden();
        }

        Sanctum::actingAs($this->baaf, ['modul1:*']);
        $this->getJson(gradingUrl($this))->assertOk()->assertJsonPath('data.can_edit', false);
        foreach ([$this->koorTe, $this->dosen, $this->mhs] as $u) {
            Sanctum::actingAs($u, ['modul1:*']);
            $this->getJson(gradingUrl($this))->assertForbidden();
        }

        Sanctum::actingAs($this->koor, ['modul1:*']);
        $this->getJson(gradingUrl($this, $this->stageTe))->assertNotFound();
        $this->putJson(gradingUrl($this, $this->stageTe), $body)->assertNotFound();
        $this->getJson(gradingUrl($this, null, null, $this->periodTe))->assertNotFound();
    });

    it('setelah periode punya kelompok: ubah bobot boleh, hapus komponen 409', function () {
        Sanctum::actingAs($this->koor, ['modul1:*']);
        $tree = $this->putJson(gradingUrl($this), ['components' => s1ifTree()])->assertOk()->json('data.components');
        Seed::group($this->if, $this->period, $this->koor->id, ['version' => 2]);

        $tree[1]['weight'] = 40;
        $tree[2]['weight'] = 20;
        $this->putJson(gradingUrl($this), ['components' => $tree])->assertOk()->assertJsonPath('data.components.2.weight', 20);

        unset($tree[2]);
        $tree[1]['weight'] = 60;
        $this->putJson(gradingUrl($this), ['components' => array_values($tree)])->assertConflict()
            ->assertJsonPath('reasons.0.code', 'assessment_component_in_use');
        expect(DB::table('assessment_components')->where('name', 'Nilai Administrasi (NAD)')->exists())->toBeTrue();
    });
});

describe('snapshot kelompok (GradingConfigReader, BR-36)', function () {
    it('snapshot memuat komponen + porsi + rubrik; ConfigurationReader menyajikannya per tahap', function () {
        Sanctum::actingAs($this->koor, ['modul1:*']);
        $this->putJson(gradingUrl($this), ['components' => s1ifTree()])->assertOk();
        $this->putJson(gradingUrl($this, $this->sidang2), ['components' => [
            ['name' => 'Nilai Sidang TA-II', 'weight' => 100, 'responsible_role' => 'examiner_1'],
        ]])->assertOk();

        $raw = app(GradingConfigReader::class)->forPeriod($this->if, $this->period);
        expect($raw['assessment_components'])->toHaveCount(8)
            ->and($raw['grade_scales'])->toBe([])
            ->and($raw['assessment_components'][0])->toHaveKeys(['id', 'parent_id', 'phase', 'name', 'weight', 'responsible_role', 'assessor_shares', 'rubric']);

        $payload = app(ConfigurationSnapshotBuilder::class)->current($this->if, $this->period);
        expect($payload->snapshot['assessment_components'])->toBe($raw['assessment_components']);

        $group = Seed::group($this->if, $this->period, $this->koor->id, $payload->snapshot);
        // Perubahan setelah kelompok dibentuk tidak mengubah snapshot kelompok.
        $this->putJson(gradingUrl($this, $this->sidang2), ['components' => [
            ['id' => $raw['assessment_components'][7]['id'], 'name' => 'Diubah', 'weight' => 100, 'responsible_role' => 'examiner_2'],
        ]])->assertOk();

        $snap = app(ConfigurationReader::class)->snapshotForGroup($group);
        $sidang1 = $snap->stage($this->sidang1);
        $ns = collect($sidang1->components)->firstWhere('name', 'Nilai Sidang (NS)');
        $a = collect($sidang1->components)->firstWhere('name', 'A Deliverables');

        expect($sidang1->components)->toHaveCount(7)
            ->and($ns->parentId)->toBeNull()
            ->and($ns->weightPercent)->toBe(40.0)
            ->and(array_map(fn ($s) => [$s->assessorRole, $s->percent], $ns->shares))->toBe([['examiner_1', 50.0], ['examiner_2', 50.0]])
            ->and($a->parentId)->toBe($ns->id)
            ->and($a->rubric[0]->label)->toBe('Kelengkapan')
            ->and($a->rubric[1]->description)->toBeNull()
            ->and($a->rubric[1]->maxScore)->toBe(40.0)
            ->and($snap->stage($this->sidang2)->components[0]->name)->toBe('Nilai Sidang TA-II');
    });
});

describe('halaman /konfigurasi/{prodi}/{periode}/penilaian', function () {
    it('akses halaman: Koordinator dan BAAF; lainnya 403; pintu masuk mengarah ke periode aktif', function () {
        $this->actingAs($this->koor)->get('/konfigurasi/penilaian')
            ->assertRedirect(route('m1.config.assessment', ['studyProgram' => $this->if, 'period' => $this->period]));
        $this->actingAs($this->koor)->get("/konfigurasi/{$this->if}/{$this->period}/penilaian")->assertOk()->assertSee('Komponen Penilaian');
        $this->actingAs($this->baaf)->get("/konfigurasi/{$this->if}/{$this->period}/penilaian")->assertOk();
        $this->actingAs($this->mhs)->get("/konfigurasi/{$this->if}/{$this->period}/penilaian")->assertForbidden();
        $this->actingAs($this->koorTe)->get("/konfigurasi/{$this->if}/{$this->period}/penilaian")->assertForbidden();
    });

    it('Livewire: tambah komponen + subkomponen + rubrik, selisih ditampilkan, simpan; BAAF baca saja', function () {
        $lw = Livewire::actingAs($this->koor)->test(AssessmentComponents::class, ['studyProgram' => $this->if, 'period' => $this->period])
            ->assertSet('stageId', $this->sempro)
            ->call('addComponent', '')
            ->call('addComponent', '')
            ->set('components.0.name', 'Nilai Sidang')->set('components.0.weight', '60')->set('components.0.responsible_role', 'examiner_1')
            ->set('components.1.name', 'Nilai Bimbingan')->set('components.1.weight', '30')
            ->call('addComponent', '0')
            ->set('components.0.children.0.name', 'Presentasi')->set('components.0.children.0.weight', '100')
            ->set('components.0.children.0.responsible_role', 'examiner_1')
            ->call('addRubric', '0.children.0')
            ->set('components.0.children.0.rubric.0.label', 'Delivery')->set('components.0.children.0.rubric.0.max_score', '100')
            ->assertSee('selisih 10%')
            ->call('save')
            ->assertHasErrors('components')
            ->assertSet('notice', null);
        expect(DB::table('assessment_components')->count())->toBe(0);

        $lw->set('components.1.weight', '40')
            ->set('components.1.shares.supervisor', '100')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('notice', 'Komponen penilaian disimpan. Berlaku untuk kelompok yang dibentuk setelah ini.');

        expect(DB::table('assessment_components')->count())->toBe(3)
            ->and(json_decode((string) DB::table('assessment_components')->where('name', 'Presentasi')->value('rubric'), true))
            ->toEqual([['label' => 'Delivery', 'description' => null, 'max_score' => 100]]); // JSONB mengurutkan ulang kunci

        // Hapus subkomponen lalu simpan: anak NS kosong, NS menjadi daun.
        $lw->call('removeComponent', '0.children.0')->call('save')->assertHasNoErrors();
        expect(DB::table('assessment_components')->count())->toBe(2);

        // Ganti ke tahap TA-2 → pohon kosong.
        $lw->set('stageId', $this->sidang2)->assertSet('components', []);

        Livewire::actingAs($this->baaf)->test(AssessmentComponents::class, ['studyProgram' => $this->if, 'period' => $this->period])
            ->assertSet('components.0.name', 'Nilai Sidang')->assertDontSee('Simpan semua')->assertDontSee('Tambah komponen utama')
            ->call('addComponent', '')->assertForbidden();
    });
});
