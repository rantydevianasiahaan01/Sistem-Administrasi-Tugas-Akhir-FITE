<?php

declare(strict_types=1);

use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul2\Features\FinalGrades\Livewire\FinalGradeGroupPage;
use App\Modules\Modul2\Features\FinalGrades\Livewire\FinalGradeIndexPage;
use App\Modules\Modul2\Features\FinalGrades\Models\FinalGrade;
use App\Modules\Modul2\Features\FinalGrades\Services\FinalGradeWorkspace;
use Database\Seeders\Modul2FinalGradeDemoSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;
use Tests\Features\Modul2\Support\RuangRubrik;
use Tests\TestCase;

// F10.2 dan F10.3: rekap nilai akhir per fase dan nilai huruf pada halaman Nilai Akhir (PostgreSQL asli).
uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function (): void {
    Storage::fake(config('modul1.files.disk', 'local'));
    $this->withoutVite();
});

/**
 * Kelompok TAIF-1 yang sudah menyelesaikan Sidang TA-I dengan nilai dosen terkunci: pembimbing 80, penguji 90,
 * sehingga NS = 0,15·80·2 + 0,35·90·2 = 87 dan NB = 80. Bobot TA-I: sidang 40, bimbingan 45, administrasi 15.
 * Fase TA-II sengaja tidak dikonfigurasi supaya hanya TA-I yang direkap.
 *
 * @return array{grup: object, koordinator: User, mahasiswa: list<int>}
 */
function kelompokRekapNilaiAkhir(bool $denganNilaiDosen = true): array
{
    $ruang = RuangRubrik::buat();
    if ($denganNilaiDosen) {
        foreach (['supervisor_1' => 80, 'supervisor_2' => 80, 'examiner_1' => 90, 'examiner_2' => 90] as $peran => $nilai) {
            RuangRubrik::kirimNilai($ruang, $peran, $nilai);
        }
    }

    $r = $ruang['r'];
    $grup = DB::table('ta_groups')->where('id', $r['groupId'])->first();
    $berkas = (int) DB::table('files')->insertGetId([
        'original_name' => 'ba.pdf', 'stored_name' => 'ba.pdf', 'path' => 'ba-rekap-'.$r['scheduleId'].'.pdf', 'mime_type' => 'application/pdf',
        'size' => 10, 'checksum_sha256' => str_repeat('d', 64), 'uploaded_by' => $r['lecturers']['supervisor_1'], 'uploaded_at' => now(),
    ]);
    $beritaAcara = (int) DB::table('minutes_submissions')->insertGetId([
        'assessment_schedule_id' => $r['scheduleId'], 'version' => 1, 'minutes_number' => 'BA-REKAP-'.$r['scheduleId'], 'outcome' => 'passed_without_revision',
        'file_id' => $berkas, 'submitted_by' => $r['lecturers']['supervisor_1'], 'submitted_at' => now(),
    ]);
    DB::table('assessment_results')->insert([
        'assessment_schedule_id' => $r['scheduleId'], 'outcome' => 'passed_without_revision', 'minutes_number' => 'BA-REKAP-'.$r['scheduleId'],
        'decided_by' => $r['lecturers']['supervisor_1'], 'decided_at' => now(), 'minutes_submission_id' => $beritaAcara,
    ]);

    Modul2FinalGradeDemoSeeder::komponenAdministrasi((int) $grup->study_program_id, (int) $grup->academic_period_id);
    DB::table('assessment_components')->where('study_program_id', $grup->study_program_id)->where('phase', 'ta_2')->delete();
    aturSkalaNilai($grup, [['A', 4.0, 81, 100, false], ['AB', 3.5, 76, 80.99, false], ['B', 3.0, 71, 75.99, false], ['C', 2.0, 56, 70.99, true], ['E', 0.0, 0, 55.99, false]]);

    return [
        'grup' => $grup,
        'koordinator' => User::query()->findOrFail(Seed::user(AccountType::Coordinator, $grup->study_program_id)->id),
        'mahasiswa' => $ruang['students'],
    ];
}

/** Ganti skala nilai prodi: [huruf, bobot, batas bawah, batas atas, batas lulus]. */
function aturSkalaNilai(object $grup, array $rentang): void
{
    DB::table('grade_scales')->where('study_program_id', $grup->study_program_id)->where('academic_period_id', $grup->academic_period_id)->delete();
    foreach ($rentang as [$huruf, $bobot, $bawah, $atas, $lulus]) {
        DB::table('grade_scales')->insert([
            'study_program_id' => $grup->study_program_id, 'academic_period_id' => $grup->academic_period_id, 'letter' => $huruf,
            'grade_point' => $bobot, 'min_score' => $bawah, 'max_score' => $atas, 'is_min_pass' => $lulus, 'is_max_extra_window' => false,
        ]);
    }
}

function halamanRekapNilaiAkhir(array $k): Testable
{
    test()->actingAs($k['koordinator']);

    return Livewire::test(FinalGradeGroupPage::class, ['kode' => 'TAIF-1']);
}

it('merekap nilai akhir sesuai bobot prodi dan mengonversinya ke huruf (AC-F10.2-01, AC-F10.3-01)', function (): void {
    $k = kelompokRekapNilaiAkhir();
    [$a, $b] = $k['mahasiswa'];

    // 0,40·87 + 0,45·80 + 0,15·90 = 84,3 → tampil 85 → A; 0,40·87 + 0,45·80 + 0,15·60 = 79,8 → tampil 80 → AB.
    $halaman = halamanRekapNilaiAkhir($k)
        ->set('skor.ta_1', [$a => '90', $b => '60'])
        ->call('simpan', 'ta_1')
        ->assertHasNoErrors()
        ->assertDontSee('belum dihitung')
        ->call('telusuri', $a)
        ->assertSee('Asal nilai TA-I')
        ->assertSee('Nilai Sidang')->assertSee('Nilai Bimbingan')->assertSee('Nilai Administrasi')
        ->assertSee('34,8')   // kontribusi sidang 0,40·87
        ->assertSee('84,3')
        ->assertSee('dibulatkan ke atas')
        ->assertSee('Lulus')
        ->call('telusuri', $a)
        ->assertDontSee('Asal nilai TA-I');

    $nilai = FinalGrade::query()->where('ta_group_id', $k['grup']->id)->where('phase', 'ta_1')->get()->keyBy('student_id');
    expect($nilai)->toHaveCount(2)
        ->and((float) $nilai[$a]->final_score)->toBe(84.3)->and($nilai[$a]->letter)->toBe('A')
        ->and((float) $nilai[$b]->final_score)->toBe(79.8)->and($nilai[$b]->letter)->toBe('AB')
        ->and((float) $nilai[$a]->defense_score)->toBe(87.0)
        ->and((float) $nilai[$a]->supervision_score)->toBe(80.0)
        ->and((float) $nilai[$a]->administration_score)->toBe(90.0)
        ->and($nilai[$a]->status)->toBe('draft')
        ->and($nilai[$a]->academic_period_id)->toBe((int) $k['grup']->academic_period_id);

    $baris = $halaman->viewData('group')['gradeRecap']['rows'];
    expect($baris[$a]['ta_1']['display'])->toBe(85)->and($baris[$a]['ta_1']['letter'])->toBe('A')
        ->and($baris[$b]['ta_1']['display'])->toBe(80)->and($baris[$b]['ta_1']['letter'])->toBe('AB')
        ->and($baris[$a]['ta_2']['configured'])->toBeFalse();

    Livewire::test(FinalGradeIndexPage::class)->assertSee('Siap difinalisasi');
});

it('tidak menghitung nilai akhir dan menyebut komponen yang kurang (AC-F10.2-02)', function (): void {
    $k = kelompokRekapNilaiAkhir(denganNilaiDosen: false);
    [$a, $b] = $k['mahasiswa'];

    $halaman = halamanRekapNilaiAkhir($k)
        ->assertSee('Nilai akhir TA-I belum dihitung. Komponen yang belum tersedia: Nilai Sidang, Nilai Bimbingan, Nilai Administrasi.')
        ->set('skor.ta_1', [$a => '90', $b => '60'])
        ->call('simpan', 'ta_1')
        ->assertSee('Nilai akhir TA-I belum dihitung. Komponen yang belum tersedia: Nilai Sidang, Nilai Bimbingan.')
        ->call('telusuri', $a)
        ->assertSee('Belum tersedia')
        ->assertSee('Belum dihitung karena komponen berikut belum tersedia: Nilai Sidang, Nilai Bimbingan.');

    expect($halaman->viewData('group')['gradeRecap']['rows'][$a]['ta_1'])->toMatchArray(['complete' => false, 'display' => null, 'letter' => null]);

    $draf = FinalGrade::query()->where('student_id', $a)->where('phase', 'ta_1')->firstOrFail();
    expect($draf->final_score)->toBeNull()->and($draf->letter)->toBeNull()->and((float) $draf->administration_score)->toBe(90.0);

    Livewire::test(FinalGradeIndexPage::class)->assertSee('Nilai administrasi terisi')->assertDontSee('Siap difinalisasi');
});

it('memakai skala nilai baru dari konfigurasi tanpa perubahan kode (AC-F10.3-02)', function (): void {
    $k = kelompokRekapNilaiAkhir();
    [$a, $b] = $k['mahasiswa'];
    halamanRekapNilaiAkhir($k)->set('skor.ta_1', [$a => '90', $b => '60'])->call('simpan', 'ta_1');

    aturSkalaNilai($k['grup'], [['A', 4.0, 90, 100, false], ['B', 3.0, 70, 89.99, true], ['E', 0.0, 0, 69.99, false]]);

    $baris = halamanRekapNilaiAkhir($k)->viewData('group')['gradeRecap']['rows'];
    expect($baris[$a]['ta_1']['letter'])->toBe('B')->and($baris[$b]['ta_1']['letter'])->toBe('B');

    // Draf tersimpan mengikuti skala baru pada penyimpanan berikutnya.
    halamanRekapNilaiAkhir($k)->call('ubah', 'ta_1')->call('simpan', 'ta_1');
    expect(FinalGrade::query()->where('student_id', $a)->where('phase', 'ta_1')->value('letter'))->toBe('B');
});

it('memberi tahu bila total bobot komponen fase bukan 100 persen', function (): void {
    $k = kelompokRekapNilaiAkhir();
    DB::table('assessment_components')->where('study_program_id', $k['grup']->study_program_id)->where('phase', 'ta_1')->where('responsible_role', 'coordinator')->update(['weight' => 25]);

    $halaman = halamanRekapNilaiAkhir($k)->assertSee('Nilai akhir TA-I belum dapat dihitung')->assertSee('Total bobot komponen nilai akhir harus 100%');

    expect($halaman->viewData('group')['gradeRecap']['complete'])->toBeFalse();
});

it('tidak menimpa nilai akhir yang sudah difinalisasi saat rekap disimpan ulang', function (): void {
    $k = kelompokRekapNilaiAkhir();
    [$a, $b] = $k['mahasiswa'];
    halamanRekapNilaiAkhir($k)->set('skor.ta_1', [$a => '90', $b => '60'])->call('simpan', 'ta_1');

    FinalGrade::query()->where('student_id', $a)->where('phase', 'ta_1')->update(['status' => 'finalized', 'finalized_by' => $k['koordinator']->id, 'finalized_at' => now()]);
    DB::table('administration_scores')->where('student_id', $b)->update(['score' => 100]);
    DB::table('administration_scores')->where('student_id', $a)->update(['score' => 0]);

    $halaman = halamanRekapNilaiAkhir($k);
    app(FinalGradeWorkspace::class)->syncDraftGrades($halaman->viewData('group'));

    expect((float) FinalGrade::query()->where('student_id', $a)->where('phase', 'ta_1')->value('final_score'))->toBe(84.3)
        ->and((float) FinalGrade::query()->where('student_id', $b)->where('phase', 'ta_1')->value('final_score'))->toBe(85.8);
});

it('mengunci kartu rekap sebelum kelompok menyelesaikan kegiatan terakhir', function (): void {
    $ruang = RuangRubrik::buat();
    $grup = DB::table('ta_groups')->where('id', $ruang['r']['groupId'])->first();
    $this->actingAs(User::query()->findOrFail(Seed::user(AccountType::Coordinator, $grup->study_program_id)->id));

    Livewire::test(FinalGradeGroupPage::class, ['kode' => 'TAIF-1'])
        ->assertSee('Rekap nilai akhir dibuka setelah kelompok menyelesaikan Sidang TA-I.')
        ->assertDontSee('Telusuri');
});
