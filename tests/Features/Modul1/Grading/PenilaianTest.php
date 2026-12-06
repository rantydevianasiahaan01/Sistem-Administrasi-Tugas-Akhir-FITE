<?php

declare(strict_types=1);

// Grading M01-06, M01-07: komponen nilai berpohon (bobot = 100%), porsi penilai, rubrik, skala nilai tanpa celah,
// klasifikasi hasil; masuk snapshot konfigurasi kelompok yang dibaca Modul 2.

use App\Contracts\Modul1\Configuration\ConfigurationReader;
use App\Models\AccountType;
use App\Modules\Modul1\Contracts\Configuration\ConfigurationSnapshotBuilder;
use App\Modules\Modul1\Features\Grading\Livewire\GradingSettings;
use App\Modules\Modul1\Features\Grading\Services\GradingService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

function skalaBaku(): array
{
    return [
        ['letter' => 'A', 'grade_point' => '4', 'min_score' => '80', 'max_score' => '100'],
        ['letter' => 'B', 'grade_point' => '3', 'min_score' => '65', 'max_score' => '79,99'],
        ['letter' => 'C', 'grade_point' => '2', 'min_score' => '55', 'max_score' => '64,99', 'is_min_pass' => true],
        ['letter' => 'E', 'grade_point' => '0', 'min_score' => '0', 'max_score' => '54,99'],
    ];
}

beforeEach(function () {
    Seed::bindRealReaders();
    $this->if = Seed::program('IF');
    $this->si = Seed::program('SI');
    $this->period = Seed::period($this->if);
    $this->koor = Seed::user(AccountType::Coordinator, $this->if);
    $this->koorSi = Seed::user(AccountType::Coordinator, $this->si);
    $this->baaf = Seed::user(AccountType::Baaf);
    Seed::profile($this->if, $this->period);
    $this->svc = app(GradingService::class);
});

it('komponen: bobot, porsi penilai = 100%, rubrik = 100; sub-komponen hanya dua tingkat (M01-06)', function () {
    $pb = $this->svc->saveComponent($this->if, $this->period, 'ta_1', ['name' => 'Nilai Pembimbing', 'weight' => '40', 'responsible_role' => 'supervisor',
        'shares' => [], 'rubric' => [['label' => 'Proses', 'max_score' => '60'], ['label' => 'Dokumen', 'max_score' => '40']]]);
    expect($pb->shares)->toHaveCount(1)->and((float) $pb->shares[0]->share)->toBe(100.0);

    $err = function (array $over) {
        try {
            $this->svc->saveComponent($this->if, $this->period, 'ta_1', $over + ['name' => 'X', 'weight' => '10', 'responsible_role' => 'supervisor', 'shares' => [], 'rubric' => []]);
        } catch (ValidationException $e) {
            return array_keys($e->errors());
        }

        return [];
    };
    expect($err(['weight' => '0']))->toContain('weight')
        ->and($err(['shares' => [['assessor_role' => 'examiner_1', 'share' => '60'], ['assessor_role' => 'examiner_2', 'share' => '30']]]))->toContain('shares')
        ->and($err(['rubric' => [['label' => 'A', 'max_score' => '70']]]))->toContain('rubric')
        ->and($err(['responsible_role' => 'mahasiswa']))->toContain('responsible_role');

    $sub = $this->svc->saveComponent($this->if, $this->period, 'ta_1', ['name' => 'Proses', 'weight' => '100', 'responsible_role' => 'supervisor', 'parent_id' => $pb->id, 'shares' => [], 'rubric' => []]);
    expect($err(['parent_id' => $sub->id]))->toContain('parent_id');

    expect(collect($this->svc->checks($this->if, $this->period, 'ta_1'))->pluck('ok')->all())->toBe([false, true]); // 40% belum 100%
    $this->svc->saveComponent($this->if, $this->period, 'ta_1', ['name' => 'Nilai Penguji', 'weight' => '60', 'responsible_role' => 'examiner_1',
        'shares' => [['assessor_role' => 'examiner_1', 'share' => '50'], ['assessor_role' => 'examiner_2', 'share' => '50']], 'rubric' => []]);
    expect(collect($this->svc->checks($this->if, $this->period, 'ta_1'))->every(fn ($c) => $c['ok']))->toBeTrue();
});

it('skala nilai: 0–100 tanpa celah/tumpang tindih, huruf unik, tepat satu batas lulus (M01-07)', function () {
    $this->svc->saveScales($this->if, $this->period, skalaBaku());
    expect(DB::table('grade_scales')->where('study_program_id', $this->if)->count())->toBe(4);

    $bad = function (callable $mut) {
        $rows = skalaBaku();
        $mut($rows);
        try {
            $this->svc->saveScales($this->if, $this->period, $rows);
        } catch (ValidationException $e) {
            return collect($e->errors())->flatten()->first();
        }

        return null;
    };
    expect($bad(fn (&$r) => $r[1]['min_score'] = '60'))->toContain('tumpang tindih')
        ->and($bad(fn (&$r) => $r[1]['max_score'] = '78'))->toContain('celah')
        ->and($bad(fn (&$r) => $r[0]['is_min_pass'] = true))->toContain('batas lulus')
        ->and($bad(fn (&$r) => $r[3]['letter'] = 'A'))->toContain('ganda')
        ->and($bad(fn (&$r) => $r[3]['min_score'] = '5'))->toContain('0 sampai 100');
});

it('klasifikasi hasil: nama unik, urutan mengikuti baris, id dipertahankan saat diubah (M01-07)', function () {
    $this->svc->saveClassifications($this->if, $this->period, [['name' => 'Lulus'], ['name' => 'Lulus dengan revisi'], ['name' => 'Tidak lulus']]);
    $rows = DB::table('result_classifications')->where('study_program_id', $this->if)->orderBy('order')->get();
    expect($rows->pluck('name')->all())->toBe(['Lulus', 'Lulus dengan revisi', 'Tidak lulus']);

    $this->svc->saveClassifications($this->if, $this->period, [
        ['id' => $rows[1]->id, 'name' => 'Lulus dengan revisi'], ['id' => $rows[0]->id, 'name' => 'Lulus tanpa revisi'],
    ]);
    $after = DB::table('result_classifications')->where('study_program_id', $this->if)->orderBy('order')->get();
    expect($after->pluck('name')->all())->toBe(['Lulus dengan revisi', 'Lulus tanpa revisi'])
        ->and($after[1]->id)->toBe($rows[0]->id)
        ->and(fn () => $this->svc->saveClassifications($this->if, $this->period, [['name' => 'A'], ['name' => 'a']]))->toThrow(ValidationException::class);
});

it('konfigurasi penilaian masuk snapshot kelompok baru dan menaikkan versi (dibaca Modul 2)', function () {
    $v0 = (int) DB::table('program_configurations')->where('study_program_id', $this->if)->where('academic_period_id', $this->period)->value('version');
    $stage = Seed::stage($this->if, $this->period, 'Seminar Proposal');
    $this->svc->saveComponent($this->if, $this->period, 'ta_1', ['name' => 'Nilai Pembimbing', 'weight' => '100', 'responsible_role' => 'supervisor',
        'shares' => [], 'rubric' => [['label' => 'A', 'max_score' => '100']]]);
    $this->svc->saveScales($this->if, $this->period, skalaBaku());

    $payload = app(ConfigurationSnapshotBuilder::class)->current($this->if, $this->period);
    $group = Seed::group($this->if, $this->period, $this->koor->id, $payload->snapshot, 'TAIF-9');
    $snap = app(ConfigurationReader::class)->snapshotForGroup($group);

    expect($payload->version)->toBeGreaterThan($v0)
        ->and(collect($snap->stage($stage)->components)->pluck('name')->all())->toContain('Nilai Pembimbing')
        ->and(collect($snap->gradeScale)->pluck('letter')->all())->toContain('A', 'C')
        ->and(collect($snap->gradeScale)->firstWhere('isMinPass', true)->letter)->toBe('C');
});

it('halaman: Koordinator prodi mengubah, BAAF hanya melihat, Koordinator prodi lain 403', function () {
    $this->actingAs($this->koor)->get('/konfigurasi/penilaian')->assertRedirect("/konfigurasi/{$this->if}/{$this->period}/penilaian");
    $this->actingAs($this->koor)->get("/konfigurasi/{$this->if}/{$this->period}/penilaian")->assertOk()->assertSee('Komponen &amp; Skala Nilai', false);
    $this->actingAs($this->baaf)->get("/konfigurasi/{$this->if}/{$this->period}/penilaian")->assertOk()->assertSee('hanya baca');
    $this->actingAs($this->koorSi)->get("/konfigurasi/{$this->if}/{$this->period}/penilaian")->assertForbidden();

    $this->actingAs($this->koor);
    Livewire::test(GradingSettings::class, ['programId' => $this->if, 'periodId' => $this->period])
        ->call('bukaKomponen')->set('compName', 'Nilai Pembimbing')->set('compWeight', '100')
        ->call('simpanKomponen')->assertHasNoErrors()->assertSee('Total bobot komponen utama: 100%');
});
