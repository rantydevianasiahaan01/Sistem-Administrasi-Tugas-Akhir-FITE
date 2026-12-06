<?php

declare(strict_types=1);

// Grading S6 — FR-M01-07 (skala nilai tanpa celah/tumpang tindih 0–100, minimum lulus, huruf maksimal
// jendela Tambahan, klasifikasi hasil). Acuan: Route API v3 §5 (`CP/grade-scale`), PRD Modul 2
// AC-F10.3-01 (skala S1IF, batas bawah inklusif) dan AC-F08.6-02 (kategori keputusan), BR-36.

use App\Contracts\Modul1\Configuration\ConfigurationReader;
use App\Models\AccountType;
use App\Modules\Modul1\Contracts\Configuration\ConfigurationSnapshotBuilder;
use App\Modules\Modul1\Features\Grading\Livewire\GradeScale;
use App\Modules\Modul1\Features\Grading\Services\GradeScaleService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

function gsUrl(object $t, ?int $program = null, ?int $period = null): string
{
    return '/api/v1/config/study-programs/'.($program ?? $t->if).'/periods/'.($period ?? $t->period).'/grade-scale';
}

function gsVersion(object $t): int
{
    return (int) DB::table('program_configurations')->where('study_program_id', $t->if)
        ->where('academic_period_id', $t->period)->value('version');
}

/** Skala S1IF berhuruf kecil (menguji normalisasi); `$shuffle` mengacak urutan band. */
function gsBody(array $override = [], bool $shuffle = false): array
{
    $bands = GradeScaleService::TEMPLATE_S1IF['bands'];
    if ($shuffle) {
        shuffle($bands);
    }
    $bands = array_map(fn ($b) => ['letter' => strtolower($b['letter'])] + $b, $bands);

    return array_merge([
        'bands' => $bands,
        'classifications' => GradeScaleService::TEMPLATE_S1IF['classifications'],
    ], $override);
}

/** @return array<string, int> indeks band per huruf pada larik bands */
function gsBandsByLetter(array $bands): array
{
    $out = [];
    foreach ($bands as $i => $b) {
        $out[strtoupper($b['letter'])] = $i;
    }

    return $out;
}

beforeEach(function () {
    Seed::bindRealReaders();
    $this->if = Seed::program('IF');
    $this->te = Seed::program('TE');
    $this->period = Seed::period($this->if);
    $this->periodTe = Seed::period($this->te);
    Seed::profile($this->if, $this->period);
    $this->sidang1 = Seed::stage($this->if, $this->period, 'Sidang TA-I', 1, 'ta_1');

    $this->koor = Seed::user(AccountType::Coordinator, $this->if);
    $this->koorTe = Seed::user(AccountType::Coordinator, $this->te);
    $this->baaf = Seed::user(AccountType::Baaf);
    $this->dosen = Seed::user(AccountType::Lecturer, $this->if);
    $this->mhs = Seed::user(AccountType::Student, $this->if);
});

describe('simpan skala dan klasifikasi (FR-M01-07 AC1)', function () {
    it('Koordinator menyimpan skala S1IF + klasifikasi; urut tertinggi, huruf besar, versi naik; kiriman sama tidak menaikkan versi', function () {
        Sanctum::actingAs($this->koor, ['modul1:*']);
        $before = gsVersion($this);

        $res = $this->putJson(gsUrl($this), gsBody([], true))->assertOk()
            ->assertJsonCount(7, 'data.bands')
            ->assertJsonPath('data.bands.0', ['letter' => 'A', 'grade_point' => 4, 'min_score' => 79.5, 'max_score' => 100, 'is_min_pass' => false, 'is_max_extra_window' => false])
            ->assertJsonPath('data.bands.6.letter', 'E')
            ->assertJsonPath('data.min_pass_letter', 'C')
            ->assertJsonPath('data.extra_window_max_letter', 'C')
            ->assertJsonPath('data.classifications.0.name', 'Lulus Tanpa Perbaikan')
            ->assertJsonPath('data.classifications.3.order', 4)
            ->assertJsonPath('data.can_edit', true);

        expect(DB::table('grade_scales')->where('academic_period_id', $this->period)->count())->toBe(7)
            ->and(gsVersion($this))->toBe($before + 1);

        $this->putJson(gsUrl($this), ['bands' => $res->json('data.bands'), 'classifications' => $res->json('data.classifications')])->assertOk();
        expect(gsVersion($this))->toBe($before + 1);

        Sanctum::actingAs($this->baaf, ['modul1:*']);
        $this->getJson(gsUrl($this))->assertOk()->assertJsonPath('data.bands', $res->json('data.bands'))
            ->assertJsonPath('data.can_edit', false);
    });

    it('klasifikasi: ubah nama + urutan per id (termasuk tukar nama), hapus yang tidak dikirim, id periode lain 422', function () {
        Sanctum::actingAs($this->koor, ['modul1:*']);
        $saved = $this->putJson(gsUrl($this), gsBody())->assertOk()->json('data');
        [$c1, $c2, $c3, $c4] = $saved['classifications'];

        $this->putJson(gsUrl($this), ['bands' => $saved['bands'], 'classifications' => [
            ['id' => $c2['id'], 'name' => $c1['name']],                   // tukar nama c1 ↔ c2
            ['id' => $c1['id'], 'name' => $c2['name'], 'description' => 'Perbaikan ≤ 2 minggu'],
            ['id' => $c4['id'], 'name' => 'Tidak Lulus'],
            ['name' => 'Ditunda'],
        ]])->assertOk()
            ->assertJsonPath('data.classifications.0.id', $c2['id'])
            ->assertJsonPath('data.classifications.0.name', 'Lulus Tanpa Perbaikan')
            ->assertJsonPath('data.classifications.1.description', 'Perbaikan ≤ 2 minggu')
            ->assertJsonPath('data.classifications.2.order', 3)
            ->assertJsonPath('data.classifications.3.name', 'Ditunda');
        expect(DB::table('result_classifications')->where('id', $c3['id'])->exists())->toBeFalse();

        // Klasifikasi prodi lain tidak boleh dipakai.
        $other = DB::table('result_classifications')->insertGetId([
            'study_program_id' => $this->te, 'academic_period_id' => $this->periodTe, 'name' => 'Lain', 'order' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->putJson(gsUrl($this), ['bands' => $saved['bands'], 'classifications' => [['id' => $other, 'name' => 'Curian']]])
            ->assertUnprocessable()->assertJsonValidationErrors('classifications.0.id');
    });
});

describe('validasi cakupan 0–100 (FR-M01-07 AC2)', function () {
    it('celah, tumpang tindih, tidak mulai dari 0, tidak berakhir di 100 = 422 + issues; tidak ada yang tersimpan', function () {
        Sanctum::actingAs($this->koor, ['modul1:*']);
        $v = gsVersion($this);

        $body = gsBody();
        $at = gsBandsByLetter($body['bands']);
        $body['bands'][$at['B']]['max_score'] = 71.97;                 // celah 71,98–71,99 sebelum AB
        $body['bands'][$at['D']]['max_score'] = 50;                    // tumpang tindih dengan C (49,5)
        $res = $this->putJson(gsUrl($this), $body)->assertUnprocessable()->assertJsonValidationErrors('bands');
        expect($res->json('errors.bands'))->toContain(
            'Ada celah antara B (s.d. 71,97) dan AB (mulai 72): nilai 71,98–71,99 belum punya huruf.',
            'Rentang C (49,5–56,99) tumpang tindih dengan D (34–50).',
        )->and(collect($res->json('issues'))->pluck('type')->sort()->values()->all())->toBe(['gap', 'overlap'])
            ->and(collect($res->json('issues'))->firstWhere('type', 'gap'))->toMatchArray(['letters' => ['B', 'AB'], 'from' => 71.98, 'to' => 71.99]);

        $body = gsBody();
        $at = gsBandsByLetter($body['bands']);
        $body['bands'][$at['E']]['min_score'] = 1;
        $body['bands'][$at['A']]['max_score'] = 99;
        $res = $this->putJson(gsUrl($this), $body)->assertUnprocessable();
        expect($res->json('errors.bands'))->toContain(
            'Skala harus mulai dari 0; huruf terendah (E) mulai dari 1.',
            'Skala harus berakhir di 100; huruf tertinggi (A) berakhir di 99.',
        )->and(collect($res->json('issues'))->pluck('type')->sort()->values()->all())->toBe(['end', 'start']);

        expect(DB::table('grade_scales')->count())->toBe(0)->and(gsVersion($this))->toBe($v);
    });

    it('huruf, bobot, rentang, minimum lulus, jendela Tambahan, klasifikasi diperiksa (422)', function () {
        Sanctum::actingAs($this->koor, ['modul1:*']);
        $body = gsBody();
        $at = gsBandsByLetter($body['bands']);
        $body['bands'][$at['AB']]['letter'] = 'a';                     // ganda dengan A
        $body['bands'][$at['B']]['grade_point'] = 5;
        $body['bands'][$at['BC']]['min_score'] = 70;                    // min > max
        $body['bands'][$at['D']]['is_min_pass'] = true;                 // dua minimum lulus
        $body['bands'][$at['E']]['is_max_extra_window'] = true;         // dua huruf maks. Tambahan
        $body['classifications'][1]['name'] = 'lulus tanpa perbaikan';  // ganda
        $body['classifications'][2]['name'] = '';

        $this->putJson(gsUrl($this), $body)->assertUnprocessable()->assertJsonValidationErrors([
            "bands.{$at['AB']}.letter", "bands.{$at['B']}.grade_point", "bands.{$at['BC']}.max_score",
            'is_min_pass', 'is_max_extra_window', 'classifications.1.name', 'classifications.2.name',
        ]);

        // Bobot huruf turun padahal rentang naik.
        $body = gsBody();
        $at = gsBandsByLetter($body['bands']);
        $body['bands'][$at['AB']]['grade_point'] = 3.0;
        $body['bands'][$at['B']]['grade_point'] = 3.25;
        $res = $this->putJson(gsUrl($this), $body)->assertUnprocessable();
        expect($res->json('errors.bands'))->toContain('Bobot AB (3) lebih kecil dari B (3,25) padahal rentangnya lebih tinggi.');

        $none = gsBody();
        $none['bands'] = array_map(fn ($b) => ['is_min_pass' => false] + $b, $none['bands']);
        $this->putJson(gsUrl($this), $none)->assertUnprocessable()->assertJsonValidationErrors('is_min_pass');

        $this->putJson(gsUrl($this), gsBody(['bands' => []]))->assertUnprocessable()->assertJsonValidationErrors('bands');
        $this->putJson(gsUrl($this), ['bands' => gsBody()['bands']])->assertUnprocessable()->assertJsonValidationErrors('classifications');
        expect(DB::table('grade_scales')->count())->toBe(0);
    });
});

describe('akses dan pemakaian (R3, BR-36)', function () {
    it('ubah hanya Koordinator prodi; lihat Koordinator dan BAAF; periode prodi lain 404; profil belum ada 409', function () {
        foreach ([$this->koorTe, $this->baaf, $this->dosen, $this->mhs] as $u) {
            Sanctum::actingAs($u, ['modul1:*']);
            $this->putJson(gsUrl($this), gsBody())->assertForbidden();
        }
        foreach ([$this->koorTe, $this->dosen, $this->mhs] as $u) {
            Sanctum::actingAs($u, ['modul1:*']);
            $this->getJson(gsUrl($this))->assertForbidden();
        }

        Sanctum::actingAs($this->koor, ['modul1:*']);
        $this->getJson(gsUrl($this, null, $this->periodTe))->assertNotFound();
        $this->getJson(gsUrl($this))->assertOk()->assertJsonPath('data.bands', [])->assertJsonPath('data.min_pass_letter', null);

        Sanctum::actingAs($this->koorTe, ['modul1:*']);
        $this->putJson(gsUrl($this, $this->te, $this->periodTe), gsBody())->assertConflict()
            ->assertJsonPath('reasons.0.code', 'config_profile_missing');
        expect(DB::table('grade_scales')->count())->toBe(0);
    });

    it('setelah periode punya kelompok: skala dan nama klasifikasi boleh diubah, hapus klasifikasi 409', function () {
        Sanctum::actingAs($this->koor, ['modul1:*']);
        $saved = $this->putJson(gsUrl($this), gsBody())->assertOk()->json('data');
        Seed::group($this->if, $this->period, $this->koor->id, ['version' => 2]);

        $classes = $saved['classifications'];
        $classes[0]['name'] = 'Lulus';
        $bands = $saved['bands'];
        $bands[0]['grade_point'] = 4;
        $this->putJson(gsUrl($this), ['bands' => $bands, 'classifications' => $classes])->assertOk()
            ->assertJsonPath('data.classifications.0.name', 'Lulus');

        array_pop($classes);
        $this->putJson(gsUrl($this), ['bands' => $bands, 'classifications' => $classes])->assertConflict()
            ->assertJsonPath('reasons.0.code', 'result_classification_in_use');
        expect(DB::table('result_classifications')->where('academic_period_id', $this->period)->count())->toBe(4);
    });

    it('snapshot kelompok memuat skala dan klasifikasi; gradeFor memakai batas bawah inklusif', function () {
        Sanctum::actingAs($this->koor, ['modul1:*']);
        $this->putJson(gsUrl($this), gsBody())->assertOk();

        $group = Seed::group($this->if, $this->period, $this->koor->id,
            app(ConfigurationSnapshotBuilder::class)->current($this->if, $this->period)->snapshot);
        $snap = app(ConfigurationReader::class)->snapshotForGroup($group);

        expect($snap->gradeFor(79.5)?->letter)->toBe('A')
            ->and($snap->gradeFor(79.49)?->letter)->toBe('AB')
            ->and($snap->gradeFor(57)?->letter)->toBe('BC')
            ->and($snap->gradeFor(0)?->letter)->toBe('E')
            ->and($snap->gradeFor(100)?->letter)->toBe('A')
            ->and(collect($snap->gradeScale)->firstWhere('isMinPass', true)->letter)->toBe('C')
            ->and(array_map(fn ($c) => [$c->name, $c->order], $snap->classifications))->toBe([
                ['Lulus Tanpa Perbaikan', 1], ['Lulus Dengan Perbaikan', 2],
                ['Tidak Lulus dengan Seminar/Sidang Ulang', 3], ['Tidak Lulus', 4],
            ]);
    });
});

describe('halaman /konfigurasi/{prodi}/{periode}/skala-nilai', function () {
    it('akses halaman: Koordinator dan BAAF; lainnya 403; pintu masuk mengarah ke periode aktif', function () {
        $this->actingAs($this->koor)->get('/konfigurasi/skala-nilai')
            ->assertRedirect(route('m1.config.grade-scale', ['studyProgram' => $this->if, 'period' => $this->period]));
        $this->actingAs($this->koor)->get("/konfigurasi/{$this->if}/{$this->period}/skala-nilai")->assertOk()->assertSee('Skala Nilai');
        $this->actingAs($this->baaf)->get("/konfigurasi/{$this->if}/{$this->period}/skala-nilai")->assertOk();
        $this->actingAs($this->mhs)->get("/konfigurasi/{$this->if}/{$this->period}/skala-nilai")->assertForbidden();
        $this->actingAs($this->koorTe)->get("/konfigurasi/{$this->if}/{$this->period}/skala-nilai")->assertForbidden();
    });

    it('Livewire: pakai skala S1IF, buat celah (error), perbaiki, simpan, urutkan klasifikasi; BAAF baca saja', function () {
        $lw = Livewire::actingAs($this->koor)->test(GradeScale::class, ['studyProgram' => $this->if, 'period' => $this->period])
            ->assertSet('bands', [])
            ->call('useTemplate')
            ->assertCount('bands', 7)->assertSet('minPass', 'C')->assertCount('classifications', 4)
            ->set('bands.2.max_score', '71.5')                         // B s.d. 71,5 → celah sampai AB (72)
            ->call('save')
            ->assertHasErrors('bands');
        expect(DB::table('grade_scales')->count())->toBe(0);

        $lw->set('bands.2.max_score', '71.99')
            ->call('moveClassification', 3, -1)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('notice', 'Skala nilai dan klasifikasi hasil disimpan. Berlaku untuk kelompok yang dibentuk setelah ini.');

        expect(DB::table('grade_scales')->count())->toBe(7)
            ->and(DB::table('grade_scales')->where('is_min_pass', true)->value('letter'))->toBe('C')
            ->and(DB::table('result_classifications')->orderBy('order')->pluck('name')->all())->toBe([
                'Lulus Tanpa Perbaikan', 'Lulus Dengan Perbaikan', 'Tidak Lulus', 'Tidak Lulus dengan Seminar/Sidang Ulang',
            ]);

        // Minimum lulus dikosongkan → error di pilihan huruf.
        $lw->set('minPass', '')->call('save')->assertHasErrors('minPass');

        Livewire::actingAs($this->baaf)->test(GradeScale::class, ['studyProgram' => $this->if, 'period' => $this->period])
            ->assertCount('bands', 7)->assertDontSee('Simpan semua')->assertDontSee('Pakai skala S1IF')
            ->call('addBand')->assertForbidden();
    });
});
